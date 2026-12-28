<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class ChatRoom extends Model
{
    public const MODES = [
        'instant' => '即時公開（承認なし・6層自動防御付き）',
        'moderated' => '承認制（管理者が承認後に表示）',
        'readonly' => '閲覧のみ（新規投稿停止）',
    ];

    protected $fillable = [
        'slug',
        'title',
        'description',
        'mode',
        'ai_moderation',
        'block_urls',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'ai_moderation' => 'boolean',
            'block_urls' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function approvedMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->where('status', 'approved');
    }

    /**
     * Expand [[chat:slug]] shortcodes inside articles and pages into an embed card.
     */
    public static function expandShortcodes(string $html, string $lang = 'ja'): string
    {
        if (!str_contains($html, '[[chat:') || !Schema::hasTable('chat_rooms')) {
            return $html;
        }
        $prefix = ($lang !== '' && $lang !== 'ja') ? '/' . $lang : '';
        return preg_replace_callback('/\[\[chat:([a-zA-Z0-9_\-]+)\]\]/', function ($m) use ($prefix, $lang) {
            $room = static::where('slug', $m[1])->where('is_active', true)->first();
            if (!$room) {
                return '';
            }
            $url = url($prefix . '/chat/' . $room->slug);
            $cnt = $room->approvedMessages()->count();
            $btnLabel = $lang === 'ja' ? '💬 チャットルームを開く →' : '💬 Open Chat Room →';
            $cntLabel = $lang === 'ja' ? "投稿 {$cnt} 件" : "{$cnt} messages";
            $title = e($room->title);
            $desc = $room->description ? '<p style="margin:6px 0 12px;color:var(--t-muted);font-size:0.9rem;">' . e($room->description) . '</p>' : '';
            return '<div class="card" style="padding:18px 20px;margin:20px 0;border-left:4px solid var(--t-primary);">'
                . '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">'
                . '<strong style="font-size:1.05rem;">💬 ' . $title . '</strong>'
                . '<span class="badge-cat" style="font-size:0.75rem;">' . e($cntLabel) . '</span>'
                . '</div>'
                . $desc
                . '<a href="' . e($url) . '" class="btn-cta" style="display:inline-flex;font-size:0.88rem;padding:8px 16px;">' . e($btnLabel) . '</a>'
                . '</div>';
        }, $html) ?? $html;
    }
}
