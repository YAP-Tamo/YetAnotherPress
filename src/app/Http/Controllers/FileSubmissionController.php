<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SecurityGuardMiddleware;
use App\Models\FileSubmission;
use App\Models\PageView;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Services\FileSubmissionScanner;
use App\Services\NotificationDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FileSubmissionController extends Controller
{
    public function create(Request $request)
    {
        if (!Schema::hasTable('file_submissions')) {
            abort(404);
        }
        $shared = app(BlogController::class)->sharedViewData($request);
        $cfg = FileSubmissionScanner::settings();

        return view('blog.submit-file', array_merge($shared, [
            'subConfig' => $cfg,
            'categories' => FileSubmission::CATEGORIES,
        ]));
    }

    public function store(Request $request)
    {
        if (SiteSetting::getValue('security_mode', 'normal') !== 'normal') {
            return back()->with('error', '現在ファイル投稿の受付を一時停止しています。');
        }
        $cfg = FileSubmissionScanner::settings();
        if (!$cfg['enabled']) {
            return back()->with('error', '現在、読者からのファイル投稿は受け付けていません。');
        }

        // Bot / honeypot / signed timestamp defense
        if ($request->filled('website_url') || PageView::isBotUserAgent($request->userAgent())) {
            SecurityLog::record('submission_spam_blocked', 'warning', ['reason' => 'honeypot_or_bot_ua']);
            return back()->with('status', '投稿を受け付けました。管理者の確認・承認後に公開されます。');
        }
        $ts = (string) $request->input('_sub_ts', '');
        $sig = (string) $request->input('_sub_sig', '');
        $expected = ($ts !== '' && ctype_digit($ts))
            ? hash_hmac('sha256', "submit:{$ts}:" . session()->getId(), (string) config('app.key'))
            : '';
        if ($expected === '' || !hash_equals($expected, $sig) || (time() - (int) $ts) < 2) {
            SecurityLog::record('submission_spam_blocked', 'warning', ['reason' => 'invalid_or_fast_submission']);
            return back()->with('error', '送信トークンが無効または送信が早すぎます。ページを再読み込みしてもう一度お試しください。');
        }

        $ip = SecurityGuardMiddleware::resolveClientIp($request);
        $rateKey = 'yap.sub_hour:' . sha1($ip ?: 'unknown') . ':' . now()->format('YmdH');
        $cnt = (int) Cache::get($rateKey, 0);
        if ($cnt >= 5) {
            return back()->withInput()->with('error', '1時間あたりの投稿上限（5件）に達しました。しばらく経ってから再度お試しください。');
        }

        $data = $request->validate([
            'submitter_name' => ['required', 'string', 'max:100'],
            'submitter_email' => ['nullable', 'email', 'max:160'],
            'title' => ['required', 'string', 'max:180'],
            'version' => ['nullable', 'string', 'max:40'],
            'category' => ['required', 'in:' . implode(',', array_keys(FileSubmission::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:3000'],
            'file' => ['required', 'file', 'max:' . ($cfg['max_mb'] * 1024)],
            'terms_agreed' => ['accepted'],
        ]);

        $uploaded = $request->file('file');
        $scan = FileSubmissionScanner::inspectAndQuarantine($uploaded);
        if (empty($scan['ok_to_store'])) {
            SecurityLog::record('submission_rejected', 'warning', [
                'reason' => $scan['error'] ?? 'rejected',
                'original_name' => mb_substr((string) $uploaded->getClientOriginalName(), 0, 120),
            ]);
            return back()->withInput()->with('error', $scan['error'] ?? 'ファイル検査に失敗しました。');
        }

        Cache::put($rateKey, $cnt + 1, now()->addHour());

        $sub = FileSubmission::create([
            'submitter_name' => trim($data['submitter_name']),
            'submitter_email' => !empty($data['submitter_email']) ? trim($data['submitter_email']) : null,
            'title' => trim($data['title']),
            'version' => !empty($data['version']) ? trim($data['version']) : '1.0',
            'category' => $data['category'],
            'description' => !empty($data['description']) ? trim($data['description']) : null,
            'original_name' => mb_substr((string) $uploaded->getClientOriginalName(), 0, 240),
            'stored_path' => $scan['stored_path'],
            'mime_type' => $scan['mime_type'],
            'size_bytes' => $scan['size_bytes'],
            'sha256' => $scan['sha256'],
            'scan_status' => $scan['scan_status'],
            'scan_score' => $scan['scan_score'],
            'scan_report_json' => $scan['report'],
            'status' => 'pending',
            'ip_address' => $ip,
        ]);

        if ($sub->scan_status === 'ng') {
            SecurityLog::record('submission_scan_ng', 'warning', [
                'submission_id' => $sub->id,
                'original_name' => $sub->original_name,
                'sha256' => $sub->sha256,
            ]);
        }

        app()->terminating(function () use ($sub) {
            $verdictLabel = match ($sub->scan_status) {
                'ok' => '✅ 自動検査 OK（安全）',
                'warning' => '⚠️ 要確認（警告あり）',
                default => '🚨 自動検査 NG（承認不可）',
            };
            NotificationDispatcher::dispatch('submission', [
                'headline' => '📤 **読者から新しいファイル投稿が届きました（隔離保存・承認待ち）**',
                'title' => $sub->title,
                'url' => route('admin.submissions.index'),
                'color' => $sub->scan_status === 'ng' ? 0xEF4444 : ($sub->scan_status === 'warning' ? 0xF59E0B : 0x0EA5E9),
                'fields' => [
                    ['name' => '投稿者', 'value' => $sub->submitter_name, 'inline' => true],
                    ['name' => 'ファイル名', 'value' => "{$sub->original_name} ({$sub->formattedSize()})", 'inline' => true],
                    ['name' => '自動セキュリティ検査', 'value' => "{$verdictLabel}（スコア {$sub->scan_score}/100）", 'inline' => true],
                    ['name' => '説明', 'value' => Str::limit((string) ($sub->description ?: '(なし)'), 400), 'inline' => false],
                ],
                'footer' => 'YetAnotherPress Safe File Submissions',
            ]);
        });

        return back()->with('status', 'ファイルを受け付け、自動セキュリティ検査を完了しました。管理者が内容を確認・承認した後に配布一覧へ公開されます。');
    }
}
