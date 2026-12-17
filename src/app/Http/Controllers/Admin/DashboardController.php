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

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'stats' => [
                'published_posts' => Post::articles()->where('status', 'published')->count(),
                'draft_posts' => Post::articles()->where('status', 'draft')->count(),
                'pages' => Post::pages()->count(),
                'pending_comments' => Comment::where('status', 'pending')->count(),
                'media_count' => Media::count(),
                'active_rules' => SecurityRule::where('is_active', true)->count(),
                'recent_warnings' => SecurityLog::whereIn('severity', ['warning', 'critical'])
                    ->where('created_at', '>=', now()->subDay())
                    ->count(),
            ],
            'securityMode' => SiteSetting::getValue('security_mode', 'normal'),
            'activeTheme' => ThemeConfig::where('is_active', true)->latest('id')->first(),
            'recentPosts' => Post::with('category')->latest('updated_at')->take(5)->get(),
            'recentLogs' => SecurityLog::latest('created_at')->take(8)->get(),
            'latestWarningLog' => SecurityLog::whereIn('severity', ['warning', 'critical'])
                ->where('created_at', '>=', now()->subDay())
                ->latest('created_at')
                ->first(),
        ]);
    }
}
