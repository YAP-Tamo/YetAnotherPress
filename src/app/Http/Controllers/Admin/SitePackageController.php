<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Services\SitePackageService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SitePackageController extends Controller
{
    public function index(Request $request)
    {
        $pending = $request->session()->get('yap_pending_package');
        if ($pending && (empty($pending['path']) || !is_file($pending['path']))) {
            $request->session()->forget('yap_pending_package');
            $pending = null;
        }

        return view('admin.packages.index', [
            'siteTitle' => SiteSetting::getValue('site_title', 'YetAnotherPress'),
            'pending' => $pending,
        ]);
    }

    public function export(Request $request)
    {
        $data = $request->validate([
            'preset' => ['nullable', 'in:design_only,template,full,custom'],
            'pack_name' => ['nullable', 'string', 'max:120'],
            'pack_description' => ['nullable', 'string', 'max:500'],
            'include_theme' => ['nullable', 'boolean'],
            'include_settings' => ['nullable', 'boolean'],
            'include_posts' => ['nullable', 'boolean'],
            'include_translations' => ['nullable', 'boolean'],
            'include_reservations' => ['nullable', 'boolean'],
            'include_assets' => ['nullable', 'boolean'],
        ]);

        $preset = $data['preset'] ?? 'template';
        $opts = [
            'pack_name' => $data['pack_name'] ?: SiteSetting::getValue('site_title', 'YetAnotherPress'),
            'pack_description' => $data['pack_description'] ?? '',
            'include_theme' => true,
            'include_settings' => true,
            'include_posts' => false,
            'include_translations' => false,
            'include_reservations' => false,
            'include_assets' => true,
        ];

        if ($preset === 'template') {
            $opts['include_posts'] = true;
            $opts['include_reservations'] = true;
        } elseif ($preset === 'full') {
            $opts['include_posts'] = true;
            $opts['include_translations'] = true;
            $opts['include_reservations'] = true;
        } elseif ($preset === 'custom') {
            $opts['include_theme'] = $request->boolean('include_theme');
            $opts['include_settings'] = $request->boolean('include_settings');
            $opts['include_posts'] = $request->boolean('include_posts');
            $opts['include_translations'] = $request->boolean('include_translations');
            $opts['include_reservations'] = $request->boolean('include_reservations');
            $opts['include_assets'] = $request->boolean('include_assets');
        }

        $result = SitePackageService::exportToZip($opts);

        SecurityLog::record('site_package_exported', 'info', [
            'preset' => $preset,
            'filename' => $result['filename'],
            'counts' => $result['manifest']['counts'] ?? [],
        ]);

        return response()->download($result['path'], $result['filename'], [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function previewImport(Request $request)
    {
        $request->validate([
            'package_zip' => ['required', 'file', 'max:51200'], // up to 50MB
        ]);

        $file = $request->file('package_zip');
        $tmpDir = storage_path('app/private/yap_packages/pending');
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }

        $token = Str::lower(Str::random(24));
        $savedPath = $tmpDir . DIRECTORY_SEPARATOR . $token . '.zip';
        $file->move($tmpDir, $token . '.zip');

        try {
            $info = SitePackageService::inspectZip($savedPath);
        } catch (\Throwable $e) {
            @unlink($savedPath);
            return back()->withErrors(['package_zip' => $e->getMessage()]);
        }

        // Remove any previous pending upload for this session
        $prev = $request->session()->get('yap_pending_package');
        if (!empty($prev['path']) && is_file($prev['path'])) {
            @unlink($prev['path']);
        }

        $request->session()->put('yap_pending_package', [
            'token' => $token,
            'path' => $savedPath,
            'original_name' => $file->getClientOriginalName(),
            'info' => $info,
        ]);

        return redirect()->route('admin.packages.index')
            ->with('status', __('パッケージを検証しました。内容を確認して「インポートを実行」してください。'));
    }

    public function applyImport(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'mode' => ['required', 'in:design_only,merge,replace_content'],
        ]);

        $pending = $request->session()->get('yap_pending_package');
        if (!$pending || ($pending['token'] ?? '') !== $data['token'] || !is_file($pending['path'] ?? '')) {
            return redirect()->route('admin.packages.index')
                ->withErrors(['package_zip' => __('アップロード済みパッケージの有効期限が切れました。再度アップロードしてください。')]);
        }

        try {
            $stats = SitePackageService::importFromZip($pending['path'], $data['mode'], (int) $request->user()->id);
        } catch (\Throwable $e) {
            return redirect()->route('admin.packages.index')
                ->withErrors(['package_zip' => __('インポートに失敗しました: ') . $e->getMessage()]);
        } finally {
            @unlink($pending['path']);
            $request->session()->forget('yap_pending_package');
        }

        $msg = sprintf(
            __('インポートが完了しました！（テーマ適用: %s / 設定: %d件 / 画像: %d枚 / 記事: %d件 / 予約枠: %d件）'),
            $stats['theme_applied'] ? 'OK' : '-',
            $stats['settings_updated'],
            $stats['assets_imported'],
            $stats['posts_imported'],
            $stats['reservations_imported']
        );

        return redirect()->route('admin.packages.index')->with('status', $msg);
    }

    public function cancelImport(Request $request)
    {
        $pending = $request->session()->get('yap_pending_package');
        if (!empty($pending['path']) && is_file($pending['path'])) {
            @unlink($pending['path']);
        }
        $request->session()->forget('yap_pending_package');

        return redirect()->route('admin.packages.index');
    }
}
