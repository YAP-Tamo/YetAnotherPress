<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Models\SiteTranslation;
use App\Services\GeminiService;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AiController extends Controller
{
    public function index()
    {
        $recentLogs = Schema::hasTable('ai_usage_logs')
            ? AiUsageLog::with('user')->latest('id')->take(20)->get()
            : collect();
        $siteTranslations = Schema::hasTable('site_translations')
            ? SiteTranslation::all()->keyBy('lang')
            : collect();

        return view('admin.ai.index', [
            'ai' => GeminiService::settingsSummary(),
            'recentLogs' => $recentLogs,
            'languages' => TranslationService::LANGUAGES,
            'siteTranslations' => $siteTranslations,
            'currentSiteHash' => TranslationService::sitePayloadHash(),
            'autoTranslateSite' => SiteSetting::getValue('auto_translate_site_on_change', '0') === '1',
            'autoTranslatePost' => SiteSetting::getValue('auto_translate_post_on_publish', '0') === '1',
            'autoTranslateLangs' => json_decode((string) SiteSetting::getValue('auto_translate_post_langs', '[]'), true) ?: [],
            'publicLangMode' => SiteSetting::getValue('public_lang_switcher_mode', 'auto'),
            'publicEnabledLangs' => json_decode((string) SiteSetting::getValue('public_enabled_langs', '[]'), true) ?: [],
            'activePublicLangs' => TranslationService::publicLanguages(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'gemini_api_key' => ['nullable', 'string', 'max:255'],
            'clear_api_key' => ['nullable'],
            'gemini_text_model' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._\-]+$/'],
            'gemini_image_model' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._\-]+$/'],
            'gemini_display_currency' => ['nullable', 'string', 'max:10'],
            'gemini_currency_rate' => ['nullable', 'numeric', 'min:0.01', 'max:100000'],
            'gemini_usd_jpy' => ['nullable', 'numeric', 'min:50', 'max:500'],
        ]);

        if ($request->boolean('clear_api_key')) {
            GeminiService::saveApiKey('');
        } elseif (!empty(trim((string) ($data['gemini_api_key'] ?? '')))) {
            GeminiService::saveApiKey($data['gemini_api_key']);
        }

        SiteSetting::setValue('gemini_text_model', $data['gemini_text_model']);
        SiteSetting::setValue('gemini_image_model', $data['gemini_image_model']);
        $dispCur = strtoupper(trim((string) ($data['gemini_display_currency'] ?? 'AUTO')));
        if ($dispCur !== 'AUTO' && !isset(GeminiService::CURRENCIES[$dispCur])) {
            $dispCur = 'AUTO';
        }
        SiteSetting::setValue('gemini_display_currency', $dispCur);
        $rawCurRate = trim((string) $request->input('gemini_currency_rate', ''));
        SiteSetting::setValue('gemini_currency_rate', ($rawCurRate !== '' && is_numeric($rawCurRate)) ? (string) (float) $rawCurRate : '');
        if ($dispCur === 'JPY' && $rawCurRate !== '' && is_numeric($rawCurRate)) {
            SiteSetting::setValue('gemini_usd_jpy', (string) (float) $rawCurRate);
        } elseif (isset($data['gemini_usd_jpy'])) {
            SiteSetting::setValue('gemini_usd_jpy', (string) $data['gemini_usd_jpy']);
        }
        SiteSetting::setValue('auto_translate_site_on_change', $request->boolean('auto_translate_site_on_change') ? '1' : '0');
        SiteSetting::setValue('auto_translate_post_on_publish', $request->boolean('auto_translate_post_on_publish') ? '1' : '0');
        $rawLangs = $request->input('auto_translate_post_langs', []);
        $validLangs = is_array($rawLangs)
            ? array_values(array_intersect($rawLangs, TranslationService::supportedCodes()))
            : [];
        SiteSetting::setValue('auto_translate_post_langs', json_encode($validLangs));

        $langMode = (string) $request->input('public_lang_switcher_mode', 'auto');
        if (!in_array($langMode, ['auto', 'custom', 'hidden', 'all'], true)) {
            $langMode = 'auto';
        }
        SiteSetting::setValue('public_lang_switcher_mode', $langMode);
        $rawPubLangs = $request->input('public_enabled_langs', []);
        $validPubLangs = is_array($rawPubLangs)
            ? array_values(array_intersect($rawPubLangs, TranslationService::supportedCodes()))
            : [];
        SiteSetting::setValue('public_enabled_langs', json_encode($validPubLangs));

        SecurityLog::record('admin_action', 'info', [
            'action' => 'ai_settings_updated',
            'has_key' => GeminiService::hasApiKey(),
            'text_model' => $data['gemini_text_model'],
        ]);

        return back()->with('status', __('Gemini AI 設定を保存しました。'));
    }

    public function testConnection()
    {
        $res = GeminiService::testConnection();
        return back()->with($res['ok'] ? 'status' : 'error', $res['message']);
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

    public function buildPrompt(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:review,expand,metadata'],
            'title' => ['nullable', 'string', 'max:255'],
            'content_md' => ['required', 'string', 'min:1', 'max:40000'],
            'tone' => ['nullable', 'in:retro-story,tech-deep,friendly'],
        ]);

        $prompt = GeminiService::buildArticlePrompt(
            $data['action'],
            (string) ($data['title'] ?? ''),
            $data['content_md'],
            (string) ($data['tone'] ?? 'retro-story')
        );

        return response()->json(['ok' => true, 'prompt' => $prompt]);
    }

    public function generateImage(Request $request)
    {
        $data = $request->validate([
            'prompt' => ['required', 'string', 'min:3', 'max:2000'],
            'aspect_ratio' => ['nullable', 'in:16:9,4:3,1:1,3:4'],
            'style' => ['nullable', 'in:retro-illustration,pixel-art,photo,diagram'],
            'apply_watermark' => ['nullable'],
        ]);

        $res = GeminiService::generateImage(
            $data['prompt'],
            (string) ($data['aspect_ratio'] ?? '16:9'),
            (string) ($data['style'] ?? 'retro-illustration'),
            $request->boolean('apply_watermark')
        );

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function translateSite(Request $request)
    {
        $data = $request->validate([
            'lang' => ['required', 'string', 'in:' . implode(',', array_diff(TranslationService::supportedCodes(), ['ja']))],
        ]);

        $res = TranslationService::translateSite($data['lang']);
        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function generateVisualData(Request $request)
    {
        $data = $request->validate([
            'kind' => ['required', 'in:table,chart'],
            'instruction' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $res = GeminiService::generateVisualData($data['kind'], $data['instruction']);
        return response()->json($res, $res['ok'] ? 200 : 422);
    }
}
