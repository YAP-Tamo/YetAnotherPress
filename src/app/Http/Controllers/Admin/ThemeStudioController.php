<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Models\ThemeConfig;
use App\Services\GeminiService;
use App\Services\ThemeCssBuilder;
use App\Services\TranslationService;
use Illuminate\Http\Request;

class ThemeStudioController extends Controller
{
    public function index()
    {
        $activeConfig = ThemeConfig::activeConfig();
        $presets = ThemeConfig::presets();
        $history = ThemeConfig::with('creator')->latest('id')->take(12)->get();
        $fonts = [
            'system-sans' => __('モダンゴシック（標準）'),
            'editorial-serif' => __('明朝体（新聞・雑誌風）'),
            'retro-mono' => __('等幅フォント（レトロPC / 技術系）'),
            'rounded-sans' => __('丸ゴシック（親しみやすい）'),
        ];

        $aiSummary = GeminiService::settingsSummary();
        $currentFavicon = SiteSetting::faviconUrl();
        $customFaviconRaw = (string) SiteSetting::getValue('site_favicon_url', '');
        $faviconPresets = SiteSetting::faviconPresets();

        return view('admin.studio.index', compact('activeConfig', 'presets', 'history', 'fonts', 'aiSummary', 'currentFavicon', 'customFaviconRaw', 'faviconPresets'));
    }

    public function updateFavicon(Request $request)
    {
        if ($request->boolean('reset_favicon')) {
            SiteSetting::setValue('site_favicon_url', '');
            return back()->with('status', __('ファビコンをデフォルトへリセットしました。'));
        }

        $preset = trim((string) $request->input('favicon_preset', ''));
        $presets = SiteSetting::faviconPresets();
        if ($preset !== '' && isset($presets[$preset])) {
            SiteSetting::setValue('site_favicon_url', $presets[$preset]['url']);
            return back()->with('status', __('ファビコンをプリセットへ変更しました。'));
        }

        if ($request->hasFile('favicon_file')) {
            $request->validate([
                'favicon_file' => ['required', 'file', 'max:512', 'mimes:png,svg,ico,jpg,jpeg,webp'],
            ]);
            $file = $request->file('favicon_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $name = 'favicon_' . time() . '.' . $ext;
            $file->storeAs('uploads', $name, 'public');
            SiteSetting::setValue('site_favicon_url', '/storage/uploads/' . $name);
            return back()->with('status', __('ファビコン画像をアップロードして設定しました。'));
        }

        $url = trim((string) $request->input('site_favicon_url', ''));
        if ($url !== '' && !preg_match('#^(https?://|/|data:image/)#i', $url)) {
            return back()->with('error', __('有効なファビコンURL（/storage/... または https://...）を指定してください。'));
        }
        SiteSetting::setValue('site_favicon_url', $url);
        return back()->with('status', __('ファビコン設定を保存しました。'));
    }

    public function aiSuggest(Request $request)
    {
        $data = $request->validate([
            'instruction' => ['required', 'string', 'min:3', 'max:1000'],
            'config' => ['nullable', 'array'],
        ]);

        $current = is_array($data['config'] ?? null)
            ? $this->sanitizeIncomingConfig($data['config'])
            : ThemeConfig::activeConfig();

        $res = GeminiService::suggestTheme($data['instruction'], $current);
        if (!$res['ok']) {
            return response()->json($res, 422);
        }

        $merged = $current;
        $merged['colors'] = array_merge($merged['colors'], $res['patch']['colors'] ?? []);
        $merged['typography'] = array_merge($merged['typography'], $res['patch']['typography'] ?? []);
        $merged['layout'] = array_merge($merged['layout'], $res['patch']['layout'] ?? []);
        $sanitized = $this->sanitizeIncomingConfig($merged);

        return response()->json([
            'ok' => true,
            'model' => $res['model'],
            'theme_name' => $res['theme_name'],
            'summary' => $res['summary'],
            'config' => $sanitized,
            'usage' => $res['usage'],
            'monthly' => $res['monthly'],
        ]);
    }

    public function preview(Request $request)
    {
        $config = $this->sanitizeIncomingConfig($request->input('config', []));
        session(['studio_preview_config' => $config]);

        return response()->json(['ok' => true]);
    }

    public function publish(Request $request)
    {
        $raw = $request->input('config_json');
        $decoded = is_string($raw) ? json_decode($raw, true) : $request->input('config', []);
        if (!is_array($decoded)) {
            return back()->with('error', __('デザイン設定データの読み込みに失敗しました。'));
        }

        $config = $this->sanitizeIncomingConfig($decoded);
        $name = trim((string) $request->input('theme_name', ''));
        if ($name === '') {
            $name = __('デザイン更新 ') . now()->format('Y-m-d H:i');
        }

        ThemeConfig::where('is_active', true)->update(['is_active' => false]);
        $saved = ThemeConfig::create([
            'name' => mb_substr($name, 0, 120),
            'is_active' => true,
            'config_json' => $config,
            'created_by' => auth()->id(),
        ]);

        ThemeConfig::clearCache();
        session()->forget('studio_preview_config');
        TranslationService::triggerAutoSyncIfEnabled();

        SecurityLog::record('theme_publish', 'info', ['theme_id' => $saved->id, 'name' => $saved->name]);

        return redirect()->route('admin.studio.index')->with('status', __('新しいデザインを公開しました（履歴にも保存されています）。'));
    }

    public function rollback(ThemeConfig $themeConfig)
    {
        ThemeConfig::where('is_active', true)->update(['is_active' => false]);
        $themeConfig->update(['is_active' => true]);
        ThemeConfig::clearCache();
        session()->forget('studio_preview_config');
        TranslationService::triggerAutoSyncIfEnabled();

        SecurityLog::record('theme_publish', 'info', ['action' => 'rollback', 'theme_id' => $themeConfig->id, 'name' => $themeConfig->name]);

        return redirect()->route('admin.studio.index')->with('status', __('「:name」へロールバックしました。', ['name' => $themeConfig->name]));
    }

    public function uploadAsset(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:4096', 'mimes:png,jpg,jpeg,webp,gif,svg'],
            'kind' => ['nullable', 'string', 'in:avatar,logo,banner'],
        ]);

        $file = $request->file('file');
        $kind = (string) $request->input('kind', 'asset');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = $kind . '_' . now()->format('Ymd_His') . '_' . \Illuminate\Support\Str::random(6) . '.' . $ext;
        $stored = $file->storeAs('uploads/studio', $filename, 'public');
        $url = '/storage/' . ltrim($stored, '/');

        SecurityLog::record('theme_asset_upload', 'info', ['kind' => $kind, 'url' => $url]);

        return response()->json([
            'ok' => true,
            'url' => $url,
        ]);
    }

    private function sanitizeIncomingConfig(array $in): array
    {
        $def = ThemeConfig::defaultConfig();

        $colors = [];
        foreach ($def['colors'] as $k => $fallback) {
            $colors[$k] = ThemeCssBuilder::sanitizeHex((string) ($in['colors'][$k] ?? $fallback), $fallback);
        }

        $allowedFonts = array_keys(ThemeCssBuilder::fontMap());
        $typo = [
            'heading_font' => in_array($in['typography']['heading_font'] ?? '', $allowedFonts, true) ? $in['typography']['heading_font'] : $def['typography']['heading_font'],
            'body_font' => in_array($in['typography']['body_font'] ?? '', $allowedFonts, true) ? $in['typography']['body_font'] : $def['typography']['body_font'],
            'base_size' => max(13, min(20, (int) ($in['typography']['base_size'] ?? $def['typography']['base_size']))),
            'line_height' => max(1.3, min(2.2, (float) ($in['typography']['line_height'] ?? $def['typography']['line_height']))),
            'heading_scale' => max(0.9, min(1.5, (float) ($in['typography']['heading_scale'] ?? $def['typography']['heading_scale']))),
        ];

        $layout = [
            'max_width' => max(860, min(2400, (int) ($in['layout']['max_width'] ?? $def['layout']['max_width']))),
            'width_mode' => in_array($in['layout']['width_mode'] ?? '', ['fixed', 'fluid'], true) ? $in['layout']['width_mode'] : 'fixed',
            'header_style' => in_array($in['layout']['header_style'] ?? '', ['split', 'centered', 'left'], true) ? $in['layout']['header_style'] : 'split',
            'post_layout' => in_array($in['layout']['post_layout'] ?? '', ['grid-2', 'grid-3', 'horizontal', 'classic', 'magazine'], true) ? $in['layout']['post_layout'] : 'grid-2',
            'thumb_fit' => in_array($in['layout']['thumb_fit'] ?? '', ['cover', 'contain'], true) ? $in['layout']['thumb_fit'] : 'cover',
            'sidebar_position' => in_array($in['layout']['sidebar_position'] ?? '', ['right', 'left', 'none'], true) ? $in['layout']['sidebar_position'] : 'right',
            'card_radius' => max(0, min(28, (int) ($in['layout']['card_radius'] ?? $def['layout']['card_radius']))),
            'card_shadow' => in_array($in['layout']['card_shadow'] ?? '', ['none', 'soft', 'elevated'], true) ? $in['layout']['card_shadow'] : 'soft',
            'content_padding' => max(14, min(42, (int) ($in['layout']['content_padding'] ?? $def['layout']['content_padding']))),
        ];

        $hero = [
            'enabled' => (bool) ($in['hero']['enabled'] ?? true),
            'badge' => mb_substr((string) ($in['hero']['badge'] ?? $def['hero']['badge']), 0, 120),
            'title' => mb_substr((string) ($in['hero']['title'] ?? $def['hero']['title']), 0, 160),
            'subtitle' => mb_substr((string) ($in['hero']['subtitle'] ?? $def['hero']['subtitle']), 0, 320),
            'cta_label' => mb_substr((string) ($in['hero']['cta_label'] ?? $def['hero']['cta_label']), 0, 60),
            'cta_url' => mb_substr((string) ($in['hero']['cta_url'] ?? $def['hero']['cta_url']), 0, 200),
            'style' => in_array($in['hero']['style'] ?? '', ['gradient', 'minimal', 'bordered'], true) ? $in['hero']['style'] : 'gradient',
        ];

        $sections = [];
        foreach ($def['sections'] as $k => $v) {
            $sections[$k] = (bool) ($in['sections'][$k] ?? $v);
        }

        $widgets = [];
        $allowedWidgets = ['search' => __('記事検索'), 'about' => __('ブログについて'), 'categories' => __('カテゴリー'), 'recent' => __('最新記事'), 'tags' => __('タグクラウド')];
        if (!empty($in['sidebar_widgets']) && is_array($in['sidebar_widgets'])) {
            foreach ($in['sidebar_widgets'] as $w) {
                $id = (string) ($w['id'] ?? '');
                if (isset($allowedWidgets[$id])) {
                    $widgets[] = [
                        'id' => $id,
                        'label' => mb_substr((string) ($w['label'] ?? $allowedWidgets[$id]), 0, 60),
                        'enabled' => (bool) ($w['enabled'] ?? true),
                    ];
                }
            }
        }
        if (empty($widgets)) {
            $widgets = $def['sidebar_widgets'];
        }

        $menu = [];
        if (!empty($in['menu']) && is_array($in['menu'])) {
            foreach (array_slice($in['menu'], 0, 10) as $item) {
                $label = trim((string) ($item['label'] ?? ''));
                $url = trim((string) ($item['url'] ?? ''));
                if ($label !== '' && $url !== '' && (str_starts_with($url, '/') || str_starts_with($url, 'https://') || str_starts_with($url, 'http://') || str_starts_with($url, '#'))) {
                    $menu[] = ['label' => mb_substr($label, 0, 40), 'url' => mb_substr($url, 0, 200)];
                }
            }
        }
        if (empty($menu)) {
            $menu = $def['menu'];
        }

        $logoUrl = trim((string) ($in['logo_url'] ?? ''));
        if ($logoUrl !== '' && !str_starts_with($logoUrl, '/') && !str_starts_with($logoUrl, 'https://')) {
            $logoUrl = '';
        }

        $headerBannerUrl = trim((string) ($in['header_banner_url'] ?? ''));
        if ($headerBannerUrl !== '' && !str_starts_with($headerBannerUrl, '/') && !str_starts_with($headerBannerUrl, 'https://')) {
            $headerBannerUrl = '';
        }

        $profile = null;
        if (isset($in['profile']) && is_array($in['profile'])) {
            $pAvatar = trim((string) ($in['profile']['avatar_url'] ?? ''));
            if ($pAvatar !== '' && !str_starts_with($pAvatar, '/') && !str_starts_with($pAvatar, 'https://')) {
                $pAvatar = '';
            }
            $pLink = trim((string) ($in['profile']['link_url'] ?? ''));
            if ($pLink !== '' && !str_starts_with($pLink, '/') && !str_starts_with($pLink, 'https://') && !str_starts_with($pLink, 'http://') && !str_starts_with($pLink, '#')) {
                $pLink = '/page/about';
            }
            $pTags = [];
            $rawTags = $in['profile']['tags'] ?? [];
            if (is_string($rawTags)) {
                $rawTags = preg_split('/[,、]+/u', $rawTags) ?: [];
            }
            if (is_array($rawTags)) {
                foreach (array_slice($rawTags, 0, 12) as $pt) {
                    $pt = trim((string) $pt);
                    if ($pt !== '') {
                        $pTags[] = mb_substr($pt, 0, 30);
                    }
                }
            }
            $profile = [
                'avatar_url' => $pAvatar,
                'name' => mb_substr((string) ($in['profile']['name'] ?? ''), 0, 80),
                'role' => mb_substr((string) ($in['profile']['role'] ?? ''), 0, 100),
                'bio' => mb_substr((string) ($in['profile']['bio'] ?? ''), 0, 500),
                'tags' => $pTags,
                'link_url' => mb_substr($pLink, 0, 200),
                'link_label' => mb_substr((string) ($in['profile']['link_label'] ?? ''), 0, 60),
                'show_message_btn' => array_key_exists('show_message_btn', $in['profile']) ? (bool) $in['profile']['show_message_btn'] : true,
            ];
        }

        $result = [
            'preset' => (string) ($in['preset'] ?? 'custom'),
            'logo_url' => $logoUrl,
            'header_banner_url' => $headerBannerUrl,
            'colors' => $colors,
            'typography' => $typo,
            'layout' => $layout,
            'hero' => $hero,
            'sections' => $sections,
            'sidebar_widgets' => $widgets,
            'menu' => $menu,
            'footer_text' => mb_substr((string) ($in['footer_text'] ?? $def['footer_text']), 0, 180),
        ];

        if ($profile !== null) {
            $result['profile'] = $profile;
        }

        return $result;
    }
}
