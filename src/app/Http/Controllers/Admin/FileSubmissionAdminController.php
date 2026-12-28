<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\FileSubmission;
use App\Models\SecurityLog;
use App\Models\SecurityRule;
use App\Models\SiteSetting;
use App\Services\FileSubmissionScanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileSubmissionAdminController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = (string) $request->query('status', 'all');
        $submissions = FileSubmission::with('publishedDownload')
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.submissions.index', [
            'submissions' => $submissions,
            'statusFilter' => $statusFilter,
            'cfg' => FileSubmissionScanner::settings(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'submissions_max_mb' => ['required', 'integer', 'min:1', 'max:50'],
            'submissions_quota_mb' => ['required', 'integer', 'min:50', 'max:5000'],
            'submissions_allowed_exts' => ['required', 'string', 'max:400'],
        ]);

        // Strip any forbidden executable extensions even if entered by mistake
        $rawExts = preg_split('/[\s,]+/', strtolower($data['submissions_allowed_exts'])) ?: [];
        $cleanExts = [];
        $blockedInput = [];
        foreach ($rawExts as $e) {
            $e = ltrim(trim($e), '.');
            if ($e === '' || !preg_match('/^[a-z0-9]{1,10}$/', $e)) {
                continue;
            }
            if (in_array($e, FileSubmissionScanner::FORBIDDEN_EXTS, true)) {
                $blockedInput[] = $e;
                continue;
            }
            $cleanExts[] = $e;
        }
        $cleanExts = array_values(array_unique($cleanExts));
        if (empty($cleanExts)) {
            $cleanExts = FileSubmissionScanner::DEFAULT_ALLOWED_EXTS;
        }

        SiteSetting::setValue('submissions_enabled', $request->boolean('submissions_enabled') ? '1' : '0');
        SiteSetting::setValue('submissions_max_mb', (string) $data['submissions_max_mb']);
        SiteSetting::setValue('submissions_quota_mb', (string) $data['submissions_quota_mb']);
        SiteSetting::setValue('submissions_allowed_exts', implode(', ', $cleanExts));

        $msg = __('読者ファイル投稿の設定を保存しました。');
        if (!empty($blockedInput)) {
            $msg .= ' ' . __('※ 危険拡張子（:exts）はセキュリティ保護のため自動的に除外されました。', ['exts' => implode(', ', $blockedInput)]);
        }
        return back()->with('status', $msg);
    }

    public function inspectDownload(FileSubmission $submission)
    {
        if (!Storage::disk('local')->exists($submission->stored_path)) {
            abort(404, '隔離ファイルが見つかりません。');
        }
        return Storage::disk('local')->download($submission->stored_path, 'quarantine_' . $submission->original_name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => 'sandbox',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function approve(Request $request, FileSubmission $submission)
    {
        // Hard security block: NG files can NEVER be approved for public release
        if ($submission->scan_status === 'ng') {
            return back()->with('error', __('自動セキュリティ検査が NG のファイルは承認・公開できません。問題を確認のうえ却下／削除してください。'));
        }
        if ($submission->status === 'approved' && $submission->published_download_id) {
            return back()->with('status', __('この投稿はすでに公開済みです。'));
        }
        if (!Storage::disk('local')->exists($submission->stored_path)) {
            return back()->with('error', __('隔離領域にファイルが見つかりません。'));
        }

        // Copy verified file into private downloads directory & register published Download
        Storage::disk('local')->makeDirectory('downloads');
        $ext = strtolower(pathinfo($submission->original_name, PATHINFO_EXTENSION));
        $baseSlug = Str::slug($submission->title) ?: ('community-' . $submission->id);
        $slug = $baseSlug;
        if (Download::where('slug', $slug)->exists()) {
            $slug .= '-' . $submission->id;
        }
        $safeFilename = $slug . ($ext !== '' ? '.' . $ext : '');
        $destRel = 'downloads/' . $safeFilename;
        if (Storage::disk('local')->exists($destRel)) {
            $safeFilename = $slug . '-' . Str::lower(Str::random(4)) . ($ext !== '' ? '.' . $ext : '');
            $destRel = 'downloads/' . $safeFilename;
        }

        copy(Storage::disk('local')->path($submission->stored_path), Storage::disk('local')->path($destRel));

        $desc = trim((string) $submission->description);
        $credit = "投稿者: {$submission->submitter_name}";
        $fullDesc = $desc !== '' ? ($desc . "\n\n" . $credit) : $credit;

        $download = Download::create([
            'user_id' => auth()->id(),
            'title' => $submission->title,
            'slug' => $slug,
            'version' => $submission->version ?: '1.0',
            'category' => $submission->category ?: 'software',
            'description' => $fullDesc,
            'original_name' => $submission->original_name,
            'filename' => $safeFilename,
            'disk_path' => $destRel,
            'mime_type' => $submission->mime_type ?: 'application/octet-stream',
            'size_bytes' => $submission->size_bytes,
            'sha256' => $submission->sha256,
            'download_count' => 0,
            'is_published' => true,
        ]);

        $submission->update([
            'status' => 'approved',
            'published_download_id' => $download->id,
            'admin_note' => trim((string) $request->input('admin_note', '')) ?: $submission->admin_note,
        ]);

        SecurityLog::record('submission_approved', 'info', [
            'submission_id' => $submission->id,
            'download_id' => $download->id,
            'sha256' => $submission->sha256,
        ]);

        return back()->with('status', __('投稿「:title」を承認し、配布ダウンロード一覧（/downloads）へ公開しました！', ['title' => $submission->title]));
    }

    public function reject(Request $request, FileSubmission $submission)
    {
        $submission->update([
            'status' => 'rejected',
            'admin_note' => trim((string) $request->input('admin_note', '')) ?: $submission->admin_note,
        ]);
        return back()->with('status', __('投稿を却下しました（非公開のまま保持されます）。'));
    }

    public function destroy(FileSubmission $submission)
    {
        if ($submission->stored_path && Storage::disk('local')->exists($submission->stored_path)) {
            Storage::disk('local')->delete($submission->stored_path);
        }
        $submission->delete();
        return back()->with('status', __('投稿と隔離ファイルを完全に削除しました。'));
    }

    public function blockIpAndDestroy(FileSubmission $submission)
    {
        $ip = trim((string) $submission->ip_address);
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            SecurityRule::updateOrCreate(
                ['rule_type' => 'ip_block', 'pattern' => $ip],
                ['reason' => 'Malicious file submission blocked (#' . $submission->id . ')', 'is_active' => true]
            );
            SecurityRule::clearCache();
        }
        if ($submission->stored_path && Storage::disk('local')->exists($submission->stored_path)) {
            Storage::disk('local')->delete($submission->stored_path);
        }
        $submission->delete();
        return back()->with('status', __('隔離ファイルを削除し、送信元 IP（' . $ip . '）を動的 WAF で遮断しました。'));
    }
}
