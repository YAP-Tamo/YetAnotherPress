<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\ThemeConfig;
use App\Services\ThemeCssBuilder;
use Illuminate\Http\Request;

class ThemeApiController extends Controller
{
    public function index()
    {
        $active = ThemeConfig::where('is_active', true)->latest('id')->first();
        $history = ThemeConfig::latest('id')->take(15)->get()->map(fn (ThemeConfig $t) => [
            'id' => $t->id,
            'name' => $t->name,
            'is_active' => (bool) $t->is_active,
            'created_at' => $t->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'ok' => true,
            'active' => $active ? [
                'id' => $active->id,
                'name' => $active->name,
                'config' => $active->config_json,
                'created_at' => $active->created_at?->toIso8601String(),
            ] : null,
            'history' => $history,
        ]);
    }

    public function store(Request $request)
    {
        $token = $request->attributes->get('api_token');
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'colors' => ['nullable', 'array'],
            'typography' => ['nullable', 'array'],
            'layout' => ['nullable', 'array'],
            'hero' => ['nullable', 'array'],
            'sections' => ['nullable', 'array'],
            'profile' => ['nullable', 'array'],
            'header_banner_url' => ['nullable', 'string', 'max:255'],
            'logo_url' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:180'],
        ]);

        $merged = self::mergeAndSanitize(ThemeConfig::activeConfig(), $data);
        $themeName = trim((string) ($data['name'] ?? '')) ?: ('API テーマ更新 ' . now()->format('Y-m-d H:i'));

        ThemeConfig::where('is_active', true)->update(['is_active' => false]);
        $saved = ThemeConfig::create([
            'name' => mb_substr($themeName, 0, 120),
            'is_active' => true,
            'config_json' => $merged,
            'created_by' => $request->user()->id,
        ]);
        ThemeConfig::clearCache();

        SecurityLog::record('api_theme_publish', 'info', [
            'token_id' => $token->id,
            'theme_id' => $saved->id,
            'name' => $saved->name,
        ]);

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $saved->id,
                'name' => $saved->name,
                'config' => $saved->config_json,
            ],
        ], 201);
    }

    public function rollback(Request $request, ThemeConfig $themeConfig)
    {
        $token = $request->attributes->get('api_token');
        ThemeConfig::where('is_active', true)->update(['is_active' => false]);
        $themeConfig->update(['is_active' => true]);
        ThemeConfig::clearCache();

        SecurityLog::record('api_theme_rollback', 'info', [
            'token_id' => $token->id,
            'theme_id' => $themeConfig->id,
            'name' => $themeConfig->name,
        ]);

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $themeConfig->id,
                'name' => $themeConfig->name,
                'is_active' => true,
            ],
        ]);
    }

    public static function mergeAndSanitize(array $base, array $patch): array
    {
        $def = ThemeConfig::defaultConfig();
        $out = $base;

        if (!empty($patch['colors']) && is_array($patch['colors'])) {
            $colors = $out['colors'] ?? $def['colors'];
            foreach ($def['colors'] as $k => $fallback) {
                if (isset($patch['colors'][$k])) {
                    $colors[$k] = ThemeCssBuilder::sanitizeHex((string) $patch['colors'][$k], $colors[$k] ?? $fallback);
                }
            }
            $out['colors'] = $colors;
        }

        if (!empty($patch['typography']) && is_array($patch['typography'])) {
            $allowedFonts = array_keys(ThemeCssBuilder::fontMap());
            $typo = $out['typography'] ?? $def['typography'];
            if (isset($patch['typography']['heading_font']) && in_array($patch['typography']['heading_font'], $allowedFonts, true)) {
                $typo['heading_font'] = $patch['typography']['heading_font'];
            }
            if (isset($patch['typography']['body_font']) && in_array($patch['typography']['body_font'], $allowedFonts, true)) {
                $typo['body_font'] = $patch['typography']['body_font'];
            }
            if (isset($patch['typography']['base_size'])) {
                $typo['base_size'] = max(13, min(20, (int) $patch['typography']['base_size']));
            }
            if (isset($patch['typography']['line_height'])) {
                $typo['line_height'] = max(1.3, min(2.2, (float) $patch['typography']['line_height']));
            }
            if (isset($patch['typography']['heading_scale'])) {
                $typo['heading_scale'] = max(0.9, min(1.5, (float) $patch['typography']['heading_scale']));
            }
            $out['typography'] = $typo;
        }

        if (!empty($patch['layout']) && is_array($patch['layout'])) {
            $layout = $out['layout'] ?? $def['layout'];
            if (isset($patch['layout']['max_width'])) {
                $layout['max_width'] = max(860, min(1400, (int) $patch['layout']['max_width']));
            }
            if (isset($patch['layout']['post_layout']) && in_array($patch['layout']['post_layout'], ['grid-2', 'grid-3', 'classic', 'magazine'], true)) {
                $layout['post_layout'] = $patch['layout']['post_layout'];
            }
            if (isset($patch['layout']['sidebar_position']) && in_array($patch['layout']['sidebar_position'], ['right', 'left', 'none'], true)) {
                $layout['sidebar_position'] = $patch['layout']['sidebar_position'];
            }
            if (isset($patch['layout']['card_radius'])) {
                $layout['card_radius'] = max(0, min(28, (int) $patch['layout']['card_radius']));
            }
            if (isset($patch['layout']['card_shadow']) && in_array($patch['layout']['card_shadow'], ['none', 'soft', 'elevated'], true)) {
                $layout['card_shadow'] = $patch['layout']['card_shadow'];
            }
            if (isset($patch['layout']['content_padding'])) {
                $layout['content_padding'] = max(14, min(42, (int) $patch['layout']['content_padding']));
            }
            $out['layout'] = $layout;
        }

        if (array_key_exists('header_banner_url', $patch)) {
            $u = trim((string) $patch['header_banner_url']);
            $out['header_banner_url'] = ($u !== '' && str_starts_with($u, '/')) ? $u : '';
        }
        if (array_key_exists('logo_url', $patch)) {
            $u = trim((string) $patch['logo_url']);
            $out['logo_url'] = ($u !== '' && str_starts_with($u, '/')) ? $u : '';
        }
        if (isset($patch['footer_text'])) {
            $out['footer_text'] = mb_substr((string) $patch['footer_text'], 0, 180);
        }
        if (!empty($patch['profile']) && is_array($patch['profile'])) {
            $p = $out['profile'] ?? [];
            foreach (['name', 'role', 'bio', 'link_label'] as $f) {
                if (isset($patch['profile'][$f])) {
                    $p[$f] = mb_substr((string) $patch['profile'][$f], 0, 400);
                }
            }
            if (isset($patch['profile']['avatar_url']) && str_starts_with((string) $patch['profile']['avatar_url'], '/')) {
                $p['avatar_url'] = (string) $patch['profile']['avatar_url'];
            }
            if (isset($patch['profile']['tags']) && is_array($patch['profile']['tags'])) {
                $p['tags'] = array_values(array_slice(array_map('strval', $patch['profile']['tags']), 0, 8));
            }
            $out['profile'] = $p;
        }

        return $out;
    }
}
