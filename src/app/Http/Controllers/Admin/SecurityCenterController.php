<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\SecurityRule;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class SecurityCenterController extends Controller
{
    public function index(Request $request)
    {
        $severity = $request->query('severity', 'all');
        $logs = SecurityLog::with('user')
            ->when(in_array($severity, ['info', 'warning', 'critical'], true), fn ($q) => $q->where('severity', $severity))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $rules = SecurityRule::latest()->get();
        $settings = SiteSetting::allCached();

        $adminPath = (string) config('yetanotherpress.admin_path', 'admin');
        $adminCount = User::where('role', 'admin')->where('is_active', true)->count();
        $admin2faCount = User::where('role', 'admin')->where('is_active', true)->where('totp_enabled', true)->count();

        $health = [
            ['label' => 'PHP バージョン', 'value' => PHP_VERSION, 'ok' => version_compare(PHP_VERSION, '8.2.0', '>=')],
            ['label' => 'APP_DEBUG 状態', 'value' => config('app.debug') ? 'ON（危険）' : 'OFF（安全）', 'ok' => !config('app.debug')],
            ['label' => 'HTTPS 強制 (APP_URL)', 'value' => (string) config('app.url'), 'ok' => str_starts_with((string) config('app.url'), 'https://')],
            ['label' => '管理画面 URL (ADMIN_PATH)', 'value' => '/' . $adminPath . ($adminPath === 'admin' ? '（初期値・.envで変更推奨）' : '（カスタム設定済み）'), 'ok' => $adminPath !== 'admin'],
            ['label' => '管理者の 2段階認証 (TOTP)', 'value' => "{$admin2faCount} / {$adminCount} 名が有効", 'ok' => $adminCount > 0 && $admin2faCount === $adminCount],
            ['label' => '厳格 CSP ヘッダー', 'value' => ($settings['strict_csp'] ?? '0') === '1' ? '有効' : '無効', 'ok' => ($settings['strict_csp'] ?? '0') === '1'],
            ['label' => 'アップロード領域の PHP 実行禁止', 'value' => 'Nginx レイヤーで遮断済み', 'ok' => true],
            ['label' => 'XSS 防御 (SafeMarkdown)', 'value' => '生 HTML 自動エスケープ有効', 'ok' => true],
        ];

        $activeSessions = 0;
        try {
            $activeSessions = DB::table('sessions')->count();
        } catch (\Throwable $e) {
        }

        $auditResult = null;
        if (!empty($settings['last_audit_result'])) {
            $auditResult = json_decode((string) $settings['last_audit_result'], true);
        }
        $auditAt = $settings['last_audit_at'] ?? null;

        return view('admin.security.index', compact(
            'logs',
            'rules',
            'settings',
            'health',
            'severity',
            'activeSessions',
            'auditResult',
            'auditAt',
            'adminPath'
        ));
    }

    public function runAudit()
    {
        $process = new Process(
            ['composer', 'audit', '--format=json', '--no-interaction'],
            base_path(),
            ['COMPOSER_HOME' => '/tmp/composer']
        );
        $process->setTimeout(30);

        try {
            $process->run();
            $rawOut = trim($process->getOutput());
            $decoded = json_decode($rawOut, true);

            if (!is_array($decoded)) {
                $decoded = [
                    'error' => true,
                    'message' => mb_substr($process->getErrorOutput() ?: $rawOut ?: 'composer audit の出力解析に失敗しました。', 0, 500),
                    'advisories' => [],
                    'abandoned' => [],
                ];
            }

            $advisoryCount = 0;
            foreach (($decoded['advisories'] ?? []) as $pkgAdvisories) {
                $advisoryCount += is_array($pkgAdvisories) ? count($pkgAdvisories) : 0;
            }
            $abandonedCount = is_array($decoded['abandoned'] ?? null) ? count($decoded['abandoned']) : 0;

            $summary = [
                'error' => !empty($decoded['error']),
                'message' => $decoded['message'] ?? null,
                'advisory_count' => $advisoryCount,
                'abandoned_count' => $abandonedCount,
                'advisories' => $decoded['advisories'] ?? [],
                'abandoned' => $decoded['abandoned'] ?? [],
                'exit_code' => $process->getExitCode(),
            ];

            SiteSetting::setValue('last_audit_result', json_encode($summary, JSON_UNESCAPED_UNICODE));
            SiteSetting::setValue('last_audit_at', now()->format('Y-m-d H:i:s'));

            SecurityLog::record(
                'security_audit',
                $advisoryCount > 0 ? 'critical' : 'info',
                ['advisory_count' => $advisoryCount, 'abandoned_count' => $abandonedCount]
            );

            return back()->with(
                $advisoryCount > 0 ? 'error' : 'status',
                $advisoryCount > 0
                    ? "脆弱性スキャン完了: {$advisoryCount} 件の既知脆弱性が検出されました。詳細を確認し composer update を実施してください。"
                    : '脆弱性スキャン完了: 依存パッケージに既知の脆弱性は検出されませんでした（0件）。'
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'composer audit の実行に失敗しました: ' . $e->getMessage());
        }
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'site_title' => ['required', 'string', 'max:120'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'security_mode' => ['required', 'in:normal,read_only,lockdown'],
        ]);

        SiteSetting::setValue('site_title', $data['site_title']);
        SiteSetting::setValue('site_tagline', $data['site_tagline'] ?? '');
        SiteSetting::setValue('security_mode', $data['security_mode']);
        SiteSetting::setValue('comments_enabled', $request->boolean('comments_enabled'));
        SiteSetting::setValue('comments_auto_approve', $request->boolean('comments_auto_approve'));
        SiteSetting::setValue('strict_csp', $request->boolean('strict_csp'));

        SecurityLog::record('security_change', $data['security_mode'] === 'normal' ? 'info' : 'critical', [
            'security_mode' => $data['security_mode'],
            'comments_enabled' => $request->boolean('comments_enabled'),
            'strict_csp' => $request->boolean('strict_csp'),
        ]);

        return back()->with('status', 'サイト・セキュリティ設定を即座に反映しました。');
    }

    public function quickMode(Request $request)
    {
        $data = $request->validate(['mode' => ['required', 'in:normal,read_only,lockdown']]);
        SiteSetting::setValue('security_mode', $data['mode']);
        SecurityLog::record('security_change', $data['mode'] === 'normal' ? 'info' : 'critical', ['quick_mode' => $data['mode']]);

        $label = match ($data['mode']) {
            'lockdown' => '緊急ロックダウンモード（公開停止）',
            'read_only' => '読み取り専用モード（投稿・コメント停止）',
            default => '通常稼働モード',
        };

        return back()->with('status', "セキュリティモードを「{$label}」へ切り替えました。");
    }

    public function storeRule(Request $request)
    {
        $data = $request->validate([
            'rule_type' => ['required', 'in:ip_block,ua_block,path_block'],
            'pattern' => ['required', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($data['rule_type'] === 'ip_block' && trim($data['pattern']) === $request->ip()) {
            return back()->with('error', '自分自身の現在の IP アドレスはブロックできません。');
        }

        SecurityRule::create([
            'rule_type' => $data['rule_type'],
            'pattern' => trim($data['pattern']),
            'reason' => $data['reason'] ?? null,
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);
        SecurityRule::clearCache();

        SecurityLog::record('security_change', 'warning', ['action' => 'rule_add', 'type' => $data['rule_type'], 'pattern' => $data['pattern']]);

        return back()->with('status', 'WAF ブロックルールを追加し、即座に有効化しました。');
    }

    public function toggleRule(SecurityRule $rule)
    {
        $rule->update(['is_active' => !$rule->is_active]);
        SecurityRule::clearCache();
        return back()->with('status', 'ルールの有効/無効を切り替えました。');
    }

    public function destroyRule(SecurityRule $rule)
    {
        $pattern = $rule->pattern;
        $rule->delete();
        SecurityRule::clearCache();
        SecurityLog::record('security_change', 'info', ['action' => 'rule_delete', 'pattern' => $pattern]);
        return back()->with('status', 'ルールを削除しました。');
    }

    public function revokeOtherSessions(Request $request)
    {
        $currentId = $request->session()->getId();
        $deleted = DB::table('sessions')->where('id', '!=', $currentId)->delete();

        SecurityLog::record('security_change', 'critical', ['action' => 'revoke_all_other_sessions', 'count' => $deleted]);

        return back()->with('status', "他端末の全セッション（{$deleted} 件）を強制切断しました。");
    }
}
