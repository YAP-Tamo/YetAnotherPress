<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\ThemeConfig;
use App\Services\GeminiService;
use Illuminate\Http\Request;

class AiApiController extends Controller
{
    public function usage()
    {
        $summary = GeminiService::settingsSummary();
        unset($summary['masked_key']);

        return response()->json([
            'ok' => true,
            'data' => $summary,
        ]);
    }

    public function assistPost(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:review,expand,metadata'],
            'title' => ['nullable', 'string', 'max:255'],
            'content_md' => ['required', 'string', 'min:5', 'max:40000'],
            'tone' => ['nullable', 'in:retro-story,tech-deep,friendly'],
        ]);

        $res = GeminiService::assistArticle(
            $data['action'],
            (string) ($data['title'] ?? ''),
            $data['content_md'],
            (string) ($data['tone'] ?? 'retro-story')
        );

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function generateImage(Request $request)
    {
        $data = $request->validate([
            'prompt' => ['required', 'string', 'min:3', 'max:2000'],
            'aspect_ratio' => ['nullable', 'in:16:9,4:3,1:1,3:4'],
            'style' => ['nullable', 'in:retro-illustration,pixel-art,photo,diagram'],
            'apply_watermark' => ['nullable', 'boolean'],
        ]);

        $res = GeminiService::generateImage(
            $data['prompt'],
            (string) ($data['aspect_ratio'] ?? '16:9'),
            (string) ($data['style'] ?? 'retro-illustration'),
            (bool) ($data['apply_watermark'] ?? false)
        );

        return response()->json($res, $res['ok'] ? 201 : 422);
    }

    public function suggestTheme(Request $request)
    {
        $token = $request->attributes->get('api_token');
        $data = $request->validate([
            'instruction' => ['required', 'string', 'min:3', 'max:1000'],
            'apply' => ['nullable', 'boolean'],
        ]);

        $shouldApply = (bool) ($data['apply'] ?? false);
        if ($shouldApply && !$token->hasScope('theme:write')) {
            return response()->json([
                'ok' => false,
                'error' => 'Applying a generated theme requires the theme:write scope.',
            ], 403);
        }

        $current = ThemeConfig::activeConfig();
        $res = GeminiService::suggestTheme($data['instruction'], $current);
        if (!$res['ok']) {
            return response()->json($res, 422);
        }

        $merged = ThemeApiController::mergeAndSanitize($current, $res['patch']);
        $publishedId = null;

        if ($shouldApply) {
            ThemeConfig::where('is_active', true)->update(['is_active' => false]);
            $saved = ThemeConfig::create([
                'name' => mb_substr($res['theme_name'] ?: 'AI API テーマ', 0, 120),
                'is_active' => true,
                'config_json' => $merged,
                'created_by' => $request->user()->id,
            ]);
            ThemeConfig::clearCache();
            $publishedId = $saved->id;

            SecurityLog::record('api_theme_publish', 'info', [
                'token_id' => $token->id,
                'theme_id' => $saved->id,
                'name' => $saved->name,
                'via' => 'ai_suggest',
            ]);
        }

        return response()->json([
            'ok' => true,
            'model' => $res['model'],
            'theme_name' => $res['theme_name'],
            'summary' => $res['summary'],
            'applied' => $shouldApply,
            'published_theme_id' => $publishedId,
            'config' => $merged,
            'usage' => $res['usage'],
            'monthly' => $res['monthly'],
        ]);
    }
}
