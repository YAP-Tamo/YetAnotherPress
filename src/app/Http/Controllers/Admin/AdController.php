<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdUnit;
use App\Models\Category;
use App\Models\SecurityLog;
use App\Models\SiteSetting;
use App\Services\AdManager;
use App\Services\TranslationService;
use Illuminate\Http\Request;

class AdController extends Controller
{
    public function index()
    {
        $yapPromo = AdManager::yapPromoSettings();
        $previewCfg = array_merge($yapPromo, ['enabled' => true]);
        $adminLang = \App\Services\AdminLocale::current();

        return view('admin.ads.index', [
            'adSettings' => AdManager::settings(),
            'yapPromo' => $yapPromo,
            'yapPromoPreviewWide' => AdManager::renderYapPromoBanner('post_bottom', $adminLang, $previewCfg),
            'yapPromoPreviewSide' => AdManager::renderYapPromoBanner('sidebar_bottom', $adminLang, $previewCfg),
            'units' => AdUnit::latest('id')->get(),
            'providers' => AdUnit::PROVIDERS,
            'placements' => AdUnit::PLACEMENTS,
            'languages' => TranslationService::LANGUAGES,
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'adsense_client_id' => ['nullable', 'string', 'max:60'],
            'ads_txt_content' => ['nullable', 'string', 'max:65000'],
            'ads_csp_extra_domains' => ['nullable', 'string', 'max:2000'],
        ]);

        $clientId = trim((string) ($data['adsense_client_id'] ?? ''));
        if ($clientId !== '' && !preg_match('/^ca-pub-\d{10,20}$/', $clientId)) {
            return back()->withInput()->with('error', __('Google AdSense ID は ca-pub- から始まる数字（例: ca-pub-1234567890123456）で入力してください。'));
        }

        SiteSetting::setValue('ads_enabled', $request->boolean('ads_enabled') ? '1' : '0');
        SiteSetting::setValue('adsense_client_id', $clientId);
        SiteSetting::setValue('adsense_auto_ads', $request->boolean('adsense_auto_ads') ? '1' : '0');
        SiteSetting::setValue('ads_show_pr_notice', $request->boolean('ads_show_pr_notice') ? '1' : '0');
        SiteSetting::setValue('ads_txt_content', trim((string) ($data['ads_txt_content'] ?? '')));
        SiteSetting::setValue('ads_csp_extra_domains', trim((string) ($data['ads_csp_extra_domains'] ?? '')));

        AdManager::clearCache();
        SecurityLog::record('admin_action', 'info', [
            'action' => 'ad_settings_updated',
            'ads_enabled' => $request->boolean('ads_enabled'),
        ]);

        return back()->with('status', __('広告全体設定（AdSense / ads.txt / CSP 連動）を保存しました。'));
    }

    public function updatePromo(Request $request)
    {
        $allowedPlacements = ['header_below', 'sidebar_top', 'sidebar_bottom', 'post_top', 'post_mid', 'post_bottom'];
        $data = $request->validate([
            'yap_promo_placements' => ['nullable', 'array'],
            'yap_promo_placements.*' => ['string', 'in:' . implode(',', $allowedPlacements)],
            'yap_promo_style' => ['required', 'in:emerald,light,cyber,minimal'],
        ]);

        $placements = array_values(array_unique($data['yap_promo_placements'] ?? []));

        SiteSetting::setValue('yap_promo_enabled', $request->boolean('yap_promo_enabled') ? '1' : '0');
        SiteSetting::setValue('yap_promo_placements', implode(',', $placements));
        SiteSetting::setValue('yap_promo_style', $data['yap_promo_style']);
        SiteSetting::setValue('yap_promo_badge_auto', $request->boolean('yap_promo_badge_auto') ? '1' : '0');
        SiteSetting::setValue('yap_promo_badge_gemini', $request->boolean('yap_promo_badge_gemini') ? '1' : '0');
        SiteSetting::setValue('yap_promo_badge_oss', $request->boolean('yap_promo_badge_oss') ? '1' : '0');

        AdManager::clearCache();
        SecurityLog::record('admin_action', 'info', [
            'action' => 'yap_promo_updated',
            'enabled' => $request->boolean('yap_promo_enabled'),
            'placements' => $placements,
            'style' => $data['yap_promo_style'],
        ]);

        return back()->with('status', __('YetAnotherPress 公式サポーターバナー設定を保存しました。普及へのご協力ありがとうございます！'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'provider' => ['required', 'in:' . implode(',', array_keys(AdUnit::PROVIDERS))],
            'placement' => ['required', 'in:' . implode(',', array_keys(AdUnit::PLACEMENTS))],
            'code_html' => ['required', 'string', 'max:20000'],
            'weight' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'target_langs' => ['nullable', 'array'],
            'target_langs.*' => ['string', 'in:' . implode(',', TranslationService::supportedCodes())],
            'target_categories' => ['nullable', 'array'],
            'target_categories.*' => ['string', 'max:100'],
        ]);

        $unit = AdUnit::create([
            'name' => trim($data['name']),
            'provider' => $data['provider'],
            'placement' => $data['placement'],
            'code_html' => $data['code_html'],
            'weight' => (int) ($data['weight'] ?? 100),
            'target_langs' => !empty($data['target_langs']) ? array_values($data['target_langs']) : null,
            'target_categories' => !empty($data['target_categories']) ? array_values($data['target_categories']) : null,
            'is_active' => true,
        ]);

        AdManager::clearCache();
        SecurityLog::record('admin_action', 'info', [
            'action' => 'ad_unit_created',
            'ad_id' => $unit->id,
            'provider' => $unit->provider,
            'placement' => $unit->placement,
        ]);

        return back()->with('status', __('広告ユニット「:name」を追加しました（ショートコード: [[ad::id]]）。', ['name' => $unit->name, 'id' => $unit->id]));
    }

    public function toggle(AdUnit $adUnit)
    {
        $adUnit->update(['is_active' => !$adUnit->is_active]);
        AdManager::clearCache();

        return back()->with('status', "広告ユニット「{$adUnit->name}」を " . ($adUnit->is_active ? __('有効') : __('停止')) . __(' にしました。'));
    }

    public function destroy(AdUnit $adUnit)
    {
        $name = $adUnit->name;
        $adUnit->delete();
        AdManager::clearCache();

        return back()->with('status', __('広告ユニット「:name」を削除しました。', ['name' => $name]));
    }
}
