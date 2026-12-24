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
            '/(bot|crawl|spider|slurp|mediapartners|bingpreview|googleother|google-inspectiontool|google-extended|google-safety|googleproducer|apis-google|feedfetcher-google|hatchfeed|agent\.meta\.ai|meta-externalagent|meta-webindexer|meta-externalfetcher|facebookexternalhit|facebookcatalog|facebot|link[\s_-]*preview|iphone os 13_2_3|elevenlabs|reflectionbot|shinkihpbot|shapbot|seranking|twitterbot|discordbot|slackbot|whatsapp|telegrambot|linkedinbot|applebot|gptbot|oai-searchbot|chatgpt-user|claudebot|claude-user|claude-web|anthropic-ai|perplexitybot|perplexity-user|cohere-ai|diffbot|omgili|bytespider|ahrefs|semrush|mj12bot|dotbot|petalbot|sogou|exabot|ia_archiver|yandex|baidu|duckduckbot|headlesschrome|phantomjs|puppeteer|playwright|selenium|scrapy|curl\/|wget\/|python-requests|python-urllib|go-http-client|java\/|apache-httpclient|libwww-perl|okhttp|axios\/|node-fetch|http_request2|uptimerobot|pingdom|datadog|check_http|zgrab|masscan|nmap|nikto|sqlmap|yap-verify|yetanotherpress-)/i',
            $ua
        );
    }
}
