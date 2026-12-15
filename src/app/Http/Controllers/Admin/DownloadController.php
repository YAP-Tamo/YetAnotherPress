<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\SecurityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DownloadController extends Controller
{
    private const ALLOWED_EXTENSIONS = [
        'zip', '7z', 'gz', 'tgz', 'tar', 'lzh',
        'pdf', 'txt', 'md',
        'd88', 'fdi', 'hdi', 'nhd', 'xdf', 'dim', 'dsk', 'rom', 'bin', 'cas', 't88',
        'exe', 'msi', 'appimage',
    ];

    public function index()
    {
        $downloads = Download::with('user')->latest()->paginate(20);
        return view('admin.downloads.index', compact('downloads'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'version' => ['nullable', 'string', 'max:40'],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'file' => ['required', 'file', 'max:65536'], // up to 64MB
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            SecurityLog::record('upload', 'warning', ['rejected_download_ext' => $ext, 'name' => $file->getClientOriginalName()]);
            return back()->with('error', __('許可されていない拡張子（.:ext）です。ZIP / 7Z / PDF / TAR.GZ などの許可ファイル形式を指定してください。', ['ext' => $ext]));
        }

        // Reject any PHP/script disguise
        $origName = $file->getClientOriginalName();
        if (preg_match('/\.(php|phtml|phar|sh|cgi|pl|jsp|asp)\b/i', $origName)) {
            SecurityLog::record('upload', 'warning', ['rejected_download_name' => $origName]);
            return back()->with('error', __('セキュリティ上、スクリプト拡張子を含むファイル名はアップロードできません。'));
        }

        $uuidName = Str::uuid()->toString() . '.' . $ext;
        $dir = 'downloads/' . now()->format('Y/m');
        // Stored in private local storage (NOT inside public/) and served via attachment controller
        $diskPath = $file->storeAs($dir, $uuidName, 'local');
        $sha256 = hash_file('sha256', $file->getRealPath());

        $baseSlug = Str::slug($data['title']) ?: 'file-' . now()->format('Ymd-His');
        $slug = $baseSlug;
        $i = 2;
        while (Download::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $i++;
        }

        $dl = Download::create([
            'user_id' => auth()->id(),
            'title' => $data['title'],
            'slug' => $slug,
            'version' => trim((string) ($data['version'] ?? '1.0.0')) ?: '1.0.0',
            'category' => trim((string) ($data['category'] ?? 'Game')) ?: 'Game',
            'description' => $data['description'] ?? null,
            'original_name' => mb_substr($origName, 0, 250),
            'filename' => $uuidName,
            'disk_path' => $diskPath,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'sha256' => $sha256,
            'is_published' => $request->boolean('is_published', true),
        ]);

        SecurityLog::record('upload', 'info', ['download_id' => $dl->id, 'slug' => $dl->slug, 'sha256' => $sha256]);

        return back()->with('status', __('配布ファイル「:title」を登録しました（SHA-256 自動計算済み）。', ['title' => $dl->title]));
    }

    public function toggle(Download $download)
    {
        $download->update(['is_published' => !$download->is_published]);
        return back()->with('status', __('公開状態を切り替えました。'));
    }

    public function destroy(Download $download)
    {
        Storage::disk('local')->delete($download->disk_path);
        $title = $download->title;
        $download->delete();
        SecurityLog::record('admin_action', 'info', ['action' => 'download_delete', 'title' => $title]);

        return back()->with('status', __('配布ファイル「:title」を削除しました。', ['title' => $title]));
    }
}
