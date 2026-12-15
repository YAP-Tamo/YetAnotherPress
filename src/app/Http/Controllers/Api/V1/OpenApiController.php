<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;

class OpenApiController extends Controller
{
    public function schema()
    {
        $siteTitle = SiteSetting::getValue('site_title', 'YetAnotherPress');
        $baseUrl = rtrim(url('/api/v1'), '/');

        $spec = [
            'openapi' => '3.1.0',
            'info' => [
                'title' => $siteTitle . ' — YetAnotherPress Web API',
                'version' => '1.0.0',
                'description' => 'Security-First & AI-Agent-Ready REST API for managing posts, categories, tags, media (auto-resize/EXIF/watermark/transform), downloads, themes, comments, and built-in Gemini / Nano Banana AI.',
            ],
            'servers' => [
                ['url' => $baseUrl, 'description' => 'Production YAP API v1'],
            ],
            'security' => [
                ['BearerAuth' => []],
                ['ApiKeyHeader' => []],
            ],
            'components' => [
                'securitySchemes' => [
                    'BearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'yap_live_...',
                        'description' => 'Pass API key in Authorization: Bearer yap_live_... header',
                    ],
                    'ApiKeyHeader' => [
                        'type' => 'apiKey',
                        'in' => 'header',
                        'name' => 'X-API-Key',
                    ],
                ],
            ],
            'paths' => [
                '/me' => [
                    'get' => [
                        'summary' => 'Verify API key, scopes, and site info',
                        'tags' => ['System'],
                        'responses' => ['200' => ['description' => 'Token and site metadata']],
                    ],
                ],
                '/posts' => [
                    'get' => [
                        'summary' => 'List posts or pages (scope: posts:read)',
                        'tags' => ['Posts'],
                        'parameters' => [
                            ['name' => 'type', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['post', 'page']]],
                            ['name' => 'status', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['draft', 'published', 'scheduled']]],
                            ['name' => 'category_slug', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'q', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'per_page', 'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 15]],
                        ],
                        'responses' => ['200' => ['description' => 'Paginated list of posts']],
                    ],
                    'post' => [
                        'summary' => 'Create post/page (scope: posts:write; publishing requires posts:publish)',
                        'tags' => ['Posts'],
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['title', 'content_md'],
                                        'properties' => [
                                            'type' => ['type' => 'string', 'enum' => ['post', 'page'], 'default' => 'post'],
                                            'title' => ['type' => 'string'],
                                            'slug' => ['type' => 'string'],
                                            'category_slug' => ['type' => 'string'],
                                            'excerpt' => ['type' => 'string'],
                                            'content_md' => ['type' => 'string'],
                                            'featured_image' => ['type' => 'string'],
                                            'tags' => ['type' => 'array', 'items' => ['type' => 'string']],
                                            'status' => ['type' => 'string', 'enum' => ['draft', 'published', 'scheduled'], 'default' => 'draft'],
                                            'published_at' => ['type' => 'string', 'format' => 'date-time'],
                                            'meta_title' => ['type' => 'string'],
                                            'meta_description' => ['type' => 'string'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => ['201' => ['description' => 'Created post']],
                    ],
                ],
                '/posts/{post}' => [
                    'get' => ['summary' => 'Get post details (scope: posts:read)', 'tags' => ['Posts'], 'responses' => ['200' => ['description' => 'Post object']]],
                    'patch' => ['summary' => 'Update post (scope: posts:write)', 'tags' => ['Posts'], 'responses' => ['200' => ['description' => 'Updated post']]],
                    'delete' => ['summary' => 'Delete post (scope: posts:publish)', 'tags' => ['Posts'], 'responses' => ['200' => ['description' => 'Deleted']]],
                ],
                '/categories' => [
                    'get' => ['summary' => 'List categories (scope: posts:read)', 'tags' => ['Taxonomy'], 'responses' => ['200' => ['description' => 'Categories']]],
                    'post' => ['summary' => 'Create category (scope: posts:write)', 'tags' => ['Taxonomy'], 'responses' => ['201' => ['description' => 'Created category']]],
                ],
                '/tags' => [
                    'get' => ['summary' => 'List tags (scope: posts:read)', 'tags' => ['Taxonomy'], 'responses' => ['200' => ['description' => 'Tags']]],
                    'post' => ['summary' => 'Create tag (scope: posts:write)', 'tags' => ['Taxonomy'], 'responses' => ['201' => ['description' => 'Created tag']]],
                ],
                '/media' => [
                    'get' => ['summary' => 'List uploaded media (scope: posts:read)', 'tags' => ['Media'], 'responses' => ['200' => ['description' => 'Media list']]],
                    'post' => [
                        'summary' => 'Upload image via multipart file or Base64 JSON with auto-resize, EXIF extraction (GPS stripped), and watermark (scope: media:write)',
                        'tags' => ['Media'],
                        'responses' => ['201' => ['description' => 'Uploaded media object with URL and Markdown tag']],
                    ],
                ],
                '/media/{media}/transform' => [
                    'post' => [
                        'summary' => 'Programmatically rotate, crop, resize, or watermark an existing image non-destructively (scope: media:write)',
                        'tags' => ['Media'],
                        'responses' => ['201' => ['description' => 'New transformed media object']],
                    ],
                ],
                '/downloads' => [
                    'get' => ['summary' => 'List downloadable files (scope: posts:read)', 'tags' => ['Downloads'], 'responses' => ['200' => ['description' => 'Downloads list']]],
                    'post' => ['summary' => 'Upload game/tool/ROM file up to 64MB with SHA-256 (scope: downloads:write)', 'tags' => ['Downloads'], 'responses' => ['201' => ['description' => 'Created download with markdown_link']]],
                ],
                '/themes' => [
                    'get' => ['summary' => 'Get active theme and revision history (scope: posts:read)', 'tags' => ['Themes'], 'responses' => ['200' => ['description' => 'Theme info']]],
                    'post' => ['summary' => 'Create and publish new theme config (scope: theme:write)', 'tags' => ['Themes'], 'responses' => ['201' => ['description' => 'Published theme']]],
                ],
                '/themes/{themeConfig}/rollback' => [
                    'post' => ['summary' => 'Rollback to a previous theme revision (scope: theme:write)', 'tags' => ['Themes'], 'responses' => ['200' => ['description' => 'Rolled back']]],
                ],
                '/ai/usage' => [
                    'get' => ['summary' => 'Get monthly Gemini API token and estimated cost summary (scope: ai:use)', 'tags' => ['AI'], 'responses' => ['200' => ['description' => 'Usage stats']]],
                ],
                '/ai/assist-post' => [
                    'post' => [
                        'summary' => 'Run Gemini review, expand (write/enrich), or metadata (titles/excerpt/tags) on article content (scope: ai:use)',
                        'tags' => ['AI'],
                        'responses' => ['200' => ['description' => 'AI result with token usage']],
                    ],
                ],
                '/ai/generate-image' => [
                    'post' => [
                        'summary' => 'Generate blog image with Nano Banana and save directly to media library (scope: ai:use)',
                        'tags' => ['AI'],
                        'responses' => ['201' => ['description' => 'Generated media object with URL']],
                    ],
                ],
                '/ai/suggest-theme' => [
                    'post' => [
                        'summary' => 'Generate a theme design from natural language and optionally publish it (scope: ai:use, plus theme:write if apply=true)',
                        'tags' => ['AI'],
                        'responses' => ['200' => ['description' => 'Suggested or applied theme']],
                    ],
                ],
                '/comments' => [
                    'get' => ['summary' => 'List comments for moderation (scope: comments:moderate)', 'tags' => ['Comments'], 'responses' => ['200' => ['description' => 'Comments list']]],
                ],
                '/comments/{comment}' => [
                    'patch' => ['summary' => 'Approve/pending/spam a comment (scope: comments:moderate)', 'tags' => ['Comments'], 'responses' => ['200' => ['description' => 'Updated comment']]],
                    'delete' => ['summary' => 'Delete comment (scope: comments:moderate)', 'tags' => ['Comments'], 'responses' => ['200' => ['description' => 'Deleted']]],
                ],
            ],
        ];

        return response()->json($spec, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
