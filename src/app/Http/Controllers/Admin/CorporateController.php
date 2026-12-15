<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\SiteDomain;
use App\Models\SiteSetting;
use App\Models\ThemeConfig;
use App\Services\CorporateService;
use Illuminate\Http\Request;

class CorporateController extends Controller
{
    public function index()
    {
        return view('admin.corporate.index', [
            'corp' => CorporateService::settings(),
            'domains' => SiteDomain::with('themeConfig')->latest('id')->get(),
            'themes' => ThemeConfig::latest('id')->take(20)->get(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'site_mode' => ['required', 'in:blog,corporate'],
            'ga4_measurement_id' => ['nullable', 'string', 'max:32'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'ceo_name' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'founded' => ['nullable', 'string', 'max:40'],
            'hero_title' => ['nullable', 'string', 'max:180'],
            'hero_subtitle' => ['nullable', 'string', 'max:400'],
            'hero_cta_label' => ['nullable', 'string', 'max:60'],
            'hero_cta_url' => ['nullable', 'string', 'max:200'],
            'services_icon' => ['nullable', 'array'],
            'services_title' => ['nullable', 'array'],
            'services_desc' => ['nullable', 'array'],
        ]);

        $ga4 = trim((string) ($data['ga4_measurement_id'] ?? ''));
        if ($ga4 !== '' && !preg_match('/^G-[A-Z0-9]{6,20}$/', $ga4)) {
            return back()->withInput()->with('error', __('GA4 測定 ID は G-XXXXXXXXXX の形式で入力してください。'));
        }

        $services = [];
        $titles = (array) ($data['services_title'] ?? []);
        $icons = (array) ($data['services_icon'] ?? []);
        $descs = (array) ($data['services_desc'] ?? []);
        foreach ($titles as $idx => $t) {
            $t = trim((string) $t);
            if ($t !== '') {
                $services[] = [
                    'icon' => mb_substr(trim((string) ($icons[$idx] ?? '✨')), 0, 8),
                    'title' => mb_substr($t, 0, 80),
                    'desc' => mb_substr(trim((string) ($descs[$idx] ?? '')), 0, 240),
                ];
            }
        }

        $corpJson = [
            'company_name' => trim((string) ($data['company_name'] ?? '')),
            'ceo_name' => trim((string) ($data['ceo_name'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'phone' => trim((string) ($data['phone'] ?? '')),
            'email' => trim((string) ($data['email'] ?? '')),
            'founded' => trim((string) ($data['founded'] ?? '')),
            'hero_title' => trim((string) ($data['hero_title'] ?? '')),
            'hero_subtitle' => trim((string) ($data['hero_subtitle'] ?? '')),
            'hero_cta_label' => trim((string) ($data['hero_cta_label'] ?? __('お問い合わせ'))),
            'hero_cta_url' => trim((string) ($data['hero_cta_url'] ?? '/contact')),
            'services' => $services,
        ];

        SiteSetting::setValue('site_mode', $data['site_mode']);
        SiteSetting::setValue('ga4_measurement_id', $ga4);
        SiteSetting::setValue('cookie_banner_enabled', $request->boolean('cookie_banner_enabled') ? '1' : '0');
        SiteSetting::setValue('corporate_config_json', json_encode($corpJson, JSON_UNESCAPED_UNICODE));

        SecurityLog::record('admin_action', 'info', [
            'action' => 'corporate_settings_updated',
            'site_mode' => $data['site_mode'],
        ]);

        return back()->with('status', __('企業サイト・GA4・Cookie 同意設定を保存しました。'));
    }

    public function generateStarterPages()
    {
        $res = CorporateService::createStarterPages((int) auth()->id());
        $msg = __('コーポレート定番ページの生成が完了しました。');
        if (!empty($res['created'])) {
            $msg .= __(' 作成（下書き）: ') . implode(__('・'), $res['created']);
        }
        if (!empty($res['skipped'])) {
            $msg .= __(' ／ 既存スキップ: ') . implode(__('・'), $res['skipped']);
        }
        return back()->with('status', $msg);
    }

    public function storeDomain(Request $request)
    {
        $data = $request->validate([
            'domain' => ['required', 'string', 'max:180', 'unique:site_domains,domain'],
            'site_title' => ['required', 'string', 'max:160'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'site_mode' => ['required', 'in:blog,corporate'],
            'theme_config_id' => ['nullable', 'integer', 'exists:theme_configs,id'],
        ]);

        SiteDomain::create([
            'domain' => strtolower(trim($data['domain'])),
            'site_title' => trim($data['site_title']),
            'site_tagline' => trim((string) ($data['site_tagline'] ?? '')) ?: null,
            'site_mode' => $data['site_mode'],
            'theme_config_id' => $data['theme_config_id'] ?: null,
            'is_active' => true,
        ]);
        SiteDomain::clearCache();

        return back()->with('status', __('マルチサイト用ドメイン「:domain」を登録しました。', ['domain' => $data['domain']]));
    }

    public function destroyDomain(SiteDomain $siteDomain)
    {
        $dom = $siteDomain->domain;
        $siteDomain->delete();
        SiteDomain::clearCache();

        return back()->with('status', __('ドメイン「:domain」を削除しました。', ['domain' => $dom]));
    }
}
