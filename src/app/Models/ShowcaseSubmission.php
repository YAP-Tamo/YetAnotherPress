<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShowcaseSubmission extends Model
{
    protected $fillable = [
        'site_url',
        'site_domain',
        'site_title',
        'site_tagline',
        'source_lang',
        'banner_url',
        'yap_version',
        'features_json',
        'draft_title',
        'draft_excerpt',
        'draft_md',
        'owner_note',
        'manage_token_hash',
        'status',
        'rejection_reason',
        'post_id',
        'published_url',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'features_json' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function verifyManageToken(string $plain): bool
    {
        $t = trim($plain);
        if ($t === '' || !$this->manage_token_hash) {
            return false;
        }
        return hash_equals($this->manage_token_hash, hash('sha256', $t));
    }

    public static function availableFeatures(): array
    {
        return [
            'autonomous_ai' => '🤖 自律投稿機能',
            'gemini' => '✨ Gemini AI 連携',
            'multilingual' => '🌐 多言語自動翻訳',
            'rich_editor' => '🎨 ハイブリッドリッチエディタ',
            'corporate' => '🏢 企業サイトモード',
            'ec' => '🛒 安全EC（Stripe）',
            'reservation' => '📅 プライバシー重視予約',
            'polls' => '📊 アンケート・投票',
        ];
    }

    public static function isOfficialHost(?string $host = null): bool
    {
        $h = strtolower(trim((string) ($host ?? request()->getHost())));
        return in_array($h, ['yetanotherpress.net', 'www.yetanotherpress.net'], true);
    }
}
