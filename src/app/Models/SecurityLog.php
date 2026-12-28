<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'event_type',
        'severity',
        'ip_address',
        'user_agent',
        'path',
        'user_id',
        'details_json',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'details_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return match ($this->event_type) {
            'security_audit' => __('依存パッケージ脆弱性診断'),
            'security_change' => __('セキュリティ設定変更'),
            'blocked_request' => __('WAF / アクセス遮断'),
            'login_failed' => __('ログイン失敗'),
            'login_success' => __('ログイン成功'),
            'api_auth_failed' => __('API認証失敗'),
            'api_ip_denied' => __('API許可外IPアクセス'),
            'api_post_create' => __('API記事作成'),
            'api_post_update' => __('API記事更新'),
            'api_post_delete' => __('API記事削除'),
            'api_media_upload' => __('APIメディア登録'),
            'api_media_transform' => __('API画像編集'),
            'api_media_delete' => __('APIメディア削除'),
            'api_comment_status' => __('APIコメント状態変更'),
            'api_comment_delete' => __('APIコメント削除'),
            'api_download_upload' => __('API配布ファイル登録'),
            'api_download_update' => __('API配布ファイル更新'),
            'api_download_delete' => __('API配布ファイル削除'),
            'api_theme_publish' => __('APIテーマ公開'),
            'api_theme_rollback' => __('APIテーマ復元'),
            'reservation_bot_blocked' => __('予約フォームBot遮断'),
            'reservation_created' => __('新規予約受付'),
            'reservation_lookup_failed' => __('予約照会失敗'),
            'reservation_cancelled_by_guest' => __('ゲストによる予約キャンセル'),
            'reservation_pii_viewed' => __('予約個人情報の閲覧'),
            'reservation_pii_shredded' => __('予約個人情報の自動消去'),
            'stripe_webhook_invalid' => __('Stripe署名検証エラー'),
            'showcase_submitted' => __('事例掲載申請'),
            'showcase_approved' => __('事例掲載承認'),
            'showcase_verify_failed' => __('事例登録の検証失敗'),
            'showcase_withdrawn' => __('事例掲載取り下げ'),
            'theme_publish' => __('テーマ公開'),
            'theme_asset_upload' => __('テーマ画像登録'),
            'admin_ip_blocked' => __('管理画面 許可外IP遮断'),
            'decoy_probe' => __('デコイ罠（不正探索検知）'),
            'decoy_auto_blocked' => __('デコイ罠 自動WAF遮断'),
            'admin_action' => __('管理画面操作'),
            default => $this->event_type,
        };
    }

    public function summary(): string
    {
        $d = is_array($this->details_json) ? $this->details_json : [];

        return match ($this->event_type) {
            'security_audit' => ($d['advisory_count'] ?? 0) > 0
                ? __('脆弱性 :count 件 / 非推奨 :abandoned 件を検出', [
                    'count' => (int) ($d['advisory_count'] ?? 0),
                    'abandoned' => (int) ($d['abandoned_count'] ?? 0),
                ])
                : __('既知の脆弱性は検出されませんでした（0件）'),
            'blocked_request' => isset($d['reason'])
                ? __('理由: :reason', ['reason' => (string) $d['reason']])
                : __('WAFルールにより遮断'),
            'security_change' => isset($d['quick_mode'])
                ? __('稼働モード変更: :mode', ['mode' => (string) $d['quick_mode']])
                : (isset($d['action']) ? __('操作: :action', ['action' => (string) $d['action']]) : __('セキュリティ設定を更新')),
            'api_post_create', 'api_post_update', 'api_post_delete' => isset($d['post_id'])
                ? __('記事 #:id', ['id' => $d['post_id']]) . (isset($d['status']) ? " ({$d['status']})" : '')
                : __('API記事操作'),
            'reservation_bot_blocked' => isset($d['reason'])
                ? __('Bot対策により遮断 (:reason)', ['reason' => (string) $d['reason']])
                : __('Bot送信を遮断'),
            'showcase_submitted', 'showcase_approved', 'showcase_withdrawn' => (string) ($d['site_url'] ?? ''),
            'admin_ip_blocked' => __('許可リスト外のIP (:ip) による管理画面アクセスを遮断', ['ip' => (string) ($d['client_ip'] ?? $this->ip_address)]),
            'decoy_probe' => __('探索パス :path を検知（:hits / :threshold 回目）', [
                'path' => (string) ($d['path'] ?? $this->path),
                'hits' => (int) ($d['hits'] ?? 1),
                'threshold' => (int) ($d['threshold'] ?? 3),
            ]),
            'decoy_auto_blocked' => __('探索パス :path の連続検知（:hits 回）により自動IP遮断を実行', [
                'path' => (string) ($d['path'] ?? $this->path),
                'hits' => (int) ($d['hits'] ?? 1),
            ]),
            'admin_action' => (string) ($d['action'] ?? ''),
            default => !empty($d)
                ? mb_substr(json_encode($d, JSON_UNESCAPED_UNICODE), 0, 90)
                : '',
        };
    }

    public function guidance(): ?string
    {
        if (!in_array($this->severity, ['warning', 'critical'], true)) {
            return null;
        }

        return match ($this->event_type) {
            'security_audit' => __('外部からの攻撃ではなく、管理画面で実行した脆弱性診断の結果です。セキュリティセンター上部の診断結果を確認し、対象パッケージをアップデートしてください。'),
            'blocked_request' => __('WAFが不正または禁止されたリクエストを自動遮断しました。単発であれば防御成功のため対処不要です。同一IPから大量に続く場合はIP遮断ルールを追加してください。'),
            'api_auth_failed', 'api_ip_denied' => __('無効なAPIトークンまたは許可外IPからのAPIアクセスを拒否しました。心当たりがない場合はAPIトークンの再発行やIP制限の見直しを行ってください。'),
            'login_failed' => __('管理画面へのログイン失敗が記録されました。心当たりがない場合は2段階認証(TOTP)の有効化とパスワード変更を推奨します。'),
            'reservation_bot_blocked' => __('スパムBotによる予約送信を自動ブロックしました。防御が正常に機能しているため基本的に対処不要です。'),
            'reservation_lookup_failed' => __('存在しない予約番号・メールでの照会が行われました。単発であれば入力ミスの可能性が高いですが、連続する場合はIPを確認してください。'),
            'stripe_webhook_invalid' => __('Stripe Webhookの署名検証に失敗しました。管理画面のWebhookシークレット設定に誤りがないか確認してください。'),
            'admin_ip_blocked' => __('管理画面IP許可リストに登録されていないIPからのアクセスを拒否しました。ご自身の回線IPが変わった場合は、サーバーで php artisan yap:unlock-admin-ip を実行すると一時解除できます。'),
            'decoy_probe' => __('WordPressログイン画面や .env 等の存在しない攻撃対象パスへの探索を検知しました。閾値に達すると自動でWAF遮断ルールへ追加されます。'),
            'decoy_auto_blocked' => __('デコイ罠を繰り返し踏んだ攻撃ボットのIPを自動でWAFブロックへ登録しました。万一誤検知があれば「動的WAFブロックルール」一覧から1クリックで解除できます。'),
            'security_change' => __('管理者によりセキュリティ設定または稼働モードが変更されました。意図した操作であれば問題ありません。'),
            'api_post_delete', 'api_media_delete', 'api_comment_delete', 'api_download_delete' => __('API経由でコンテンツが削除されました。意図した自動処理であれば問題ありません。'),
            default => __('心当たりのない操作や連続発生がある場合は、IPアドレスとパスを確認し、必要に応じてWAFルールで遮断してください。'),
        };
    }

    public static function record(
        string $eventType,
        string $severity = 'info',
        array $details = [],
        ?int $userId = null
    ): void {
        try {
            $req = request();
            static::create([
                'event_type' => $eventType,
                'severity' => $severity,
                'ip_address' => $req ? \App\Http\Middleware\SecurityGuardMiddleware::resolveClientIp($req) : null,
                'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 250) : null,
                'path' => $req ? mb_substr('/' . ltrim($req->path(), '/'), 0, 250) : null,
                'user_id' => $userId ?? auth()->id(),
                'details_json' => $details,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Never break app flow if audit log write fails
        }
    }
}
