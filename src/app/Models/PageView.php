<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'viewed_date',
        'lang',
        'post_id',
        'path',
        'referer_host',
        'visitor_hash',
        'is_bot',
        'created_at',
    ];

    protected $casts = [
        'viewed_date' => 'date',
        'is_bot' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public static function isBotUserAgent(?string $ua): bool
    {
        if (!$ua || trim($ua) === '') {
            return true;
        }
        return (bool) preg_match(
            '/(bot|crawl|spider|slurp|mediapartners|bingpreview|facebookexternalhit|twitterbot|discordbot|slackbot|whatsapp|telegrambot|linkedinbot|applebot|gptbot|claudebot|perplexitybot|bytespider|ahrefs|semrush|mj12bot|dotbot|petalbot|yandex|baidu|duckduckbot|headlesschrome|phantomjs|puppeteer|playwright|curl\/|wget\/|python-requests|python-urllib|go-http-client|http_request2|yap-verify)/i',
            $ua
        );
    }
}
