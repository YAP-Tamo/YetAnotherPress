<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Post;
use App\Models\SecurityLog;
use App\Models\SecurityRule;
use App\Models\SiteSetting;
use App\Models\ThemeConfig;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $since = now()->subDay();
        $dismissedRaw = trim((string) SiteSetting::getValue('dashboard_warnings_dismissed_at', ''));
        if ($dismissedRaw !== '') {
            try {
                $dismissedAt = Carbon::parse($dismissedRaw);
                if ($dismissedAt->greaterThan($since)) {
                    $since = $dismissedAt;
                }
            } catch (\Throwable) {
            }
        }

        // Auto-resolve past security_audit warnings when the latest vulnerability scan is clean (0 advisories)
        $auditResolved = false;
        $rawAudit = SiteSetting::getValue('last_audit_result', '');
        if ($rawAudit !== '') {
            $parsedAudit = json_decode((string) $rawAudit, true);
            if (is_array($parsedAudit) && empty($parsedAudit['error']) && (int) ($parsedAudit['advisory_count'] ?? -1) === 0) {
                $auditResolved = true;
            }
        }

        $warningQuery = SecurityLog::whereIn('severity', ['warning', 'critical'])
            ->where('created_at', '>', $since)
            ->when($auditResolved, fn ($q) => $q->where('event_type', '!=', 'security_audit'));

        return view('admin.dashboard', [
            'stats' => [
                'published_posts' => Post::articles()->where('status', 'published')->count(),
                'draft_posts' => Post::articles()->where('status', 'draft')->count(),
                'pages' => Post::pages()->count(),
                'pending_comments' => Comment::where('status', 'pending')->count(),
                'media_count' => Media::count(),
                'active_rules' => SecurityRule::where('is_active', true)->count(),
                'recent_warnings' => (clone $warningQuery)->count(),
            ],
            'securityMode' => SiteSetting::getValue('security_mode', 'normal'),
            'activeTheme' => ThemeConfig::where('is_active', true)->latest('id')->first(),
            'recentPosts' => Post::with('category')->latest('updated_at')->take(5)->get(),
            'recentLogs' => SecurityLog::latest('created_at')->take(8)->get(),
            'latestWarningLog' => (clone $warningQuery)->latest('created_at')->first(),
        ]);
    }

    public function dismissWarnings()
    {
        SiteSetting::setValue('dashboard_warnings_dismissed_at', now()->toIso8601String());
        return back()->with('status', __('表示中のセキュリティ警告を確認済みにしました（監査ログ本体はセキュリティセンターに保持されます）。'));
    }
}
