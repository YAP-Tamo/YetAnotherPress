<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiToken extends Model
{
    public const AVAILABLE_SCOPES = [
        'posts:read' => '記事・固定ページ・メディア・テーマの閲覧（下書き含む）',
        'posts:write' => '記事・固定ページ・カテゴリー・タグの作成/編集（下書き）',
        'posts:publish' => '記事の公開・予約公開・削除',
        'media:write' => '画像のアップロード・API編集（回転/切抜/透かし）',
        'downloads:write' => '配布ファイルのアップロード・管理',
        'theme:write' => 'テーマの作成・公開・ロールバック',
        'ai:use' => 'YAP内蔵 Gemini / Nano Banana API の利用',
        'comments:moderate' => 'コメントの閲覧・承認・削除',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'token_prefix',
        'token_hash',
        'scopes',
        'allowed_ips',
        'last_used_at',
        'last_used_ip',
        'expires_at',
        'revoked_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function generatePlainToken(): string
    {
        return 'yap_live_' . bin2hex(random_bytes(24));
    }

    public static function hashToken(string $plain): string
    {
        return hash('sha256', trim($plain));
    }

    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }
        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }
        return true;
    }

    public function hasScope(string $scope): bool
    {
        $scopes = is_array($this->scopes) ? $this->scopes : [];
        return in_array('*', $scopes, true) || in_array($scope, $scopes, true);
    }

    public function isIpAllowed(?string $ip): bool
    {
        $raw = trim((string) $this->allowed_ips);
        if ($raw === '') {
            return true;
        }
        if (!$ip) {
            return false;
        }
        $allowed = array_filter(array_map('trim', explode(',', $raw)));
        return in_array($ip, $allowed, true);
    }
}
