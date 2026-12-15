@extends('layouts.admin')

@section('title', __('企業サイト・解析・マルチサイト設定'))
@section('heading', __('企業サイト・GA4 解析・Cookie 同意・マルチサイト設定'))

@section('content')
<div class="card">
    <h2>{{ __('トップページ構成・企業情報（Organization JSON-LD）・GA4・Cookie 同意') }}</h2>
    <form action="{{ route('admin.corporate.settings') }}" method="post">
        @csrf
        <div class="grid-3">
            <div class="field">
                <label>{{ __('サイト動作モード') }}</label>
                <select name="site_mode">
                    <option value="blog" @selected($corp['site_mode'] === 'blog')>{{ __('📝 ブログモード（トップ＝新着記事一覧）') }}</option>
                    <option value="corporate" @selected($corp['site_mode'] === 'corporate')>{{ __('🏢 コーポレートモード（トップ＝企業LP＋お知らせ）') }}</option>
                </select>
            </div>
            <div class="field">
                <label>{{ __('Google Analytics 4 測定 ID（任意・CSP 自動許可）') }}</label>
                <input type="text" name="ga4_measurement_id" class="input" value="{{ old('ga4_measurement_id', $corp['ga4_measurement_id']) }}" placeholder="G-XXXXXXXXXX" style="font-family:monospace;">
            </div>
            <div class="field" style="display:flex;align-items:flex-end;">
                <label style="display:inline-flex;align-items:center;gap:8px;color:var(--a-text);margin-bottom:8px;cursor:pointer;">
                    <input type="checkbox" name="cookie_banner_enabled" value="1" @checked($corp['cookie_banner_enabled'])>
                    {{ __('Cookie 同意バナーを表示（GDPR / 電気通信事業法対応）') }}
                </label>
            </div>
        </div>

        <h3 style="font-size:0.92rem;margin:14px 0 8px;color:var(--a-accent);">{{ __('会社・組織情報（フッター＆Google Organization 構造化データ）') }}</h3>
        <div class="grid-3">
            <div class="field"><label>{{ __('会社名 / 屋号') }}</label><input type="text" name="company_name" class="input" value="{{ old('company_name', $corp['company_name']) }}"></div>
            <div class="field"><label>{{ __('代表者名') }}</label><input type="text" name="ceo_name" class="input" value="{{ old('ceo_name', $corp['ceo_name']) }}"></div>
            <div class="field"><label>{{ __('設立') }}</label><input type="text" name="founded" class="input" value="{{ old('founded', $corp['founded']) }}"></div>
            <div class="field"><label>{{ __('所在地') }}</label><input type="text" name="address" class="input" value="{{ old('address', $corp['address']) }}"></div>
            <div class="field"><label>{{ __('電話番号（任意）') }}</label><input type="text" name="phone" class="input" value="{{ old('phone', $corp['phone']) }}"></div>
            <div class="field"><label>{{ __('代表メール（任意）') }}</label><input type="email" name="email" class="input" value="{{ old('email', $corp['email']) }}"></div>
        </div>

        <h3 style="font-size:0.92rem;margin:14px 0 8px;color:var(--a-accent);">{{ __('コーポレート LP トップ設定（コーポレートモード時のみ表示）') }}</h3>
        <div class="grid-2">
            <div class="field"><label>{{ __('メインキャッチコピー') }}</label><input type="text" name="hero_title" class="input" value="{{ old('hero_title', $corp['hero_title']) }}"></div>
            <div class="field"><label>{{ __('CTA ボタン文字 / リンク先') }}</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <input type="text" name="hero_cta_label" class="input" value="{{ old('hero_cta_label', $corp['hero_cta_label']) }}">
                    <input type="text" name="hero_cta_url" class="input" value="{{ old('hero_cta_url', $corp['hero_cta_url']) }}">
                </div>
            </div>
        </div>
        <div class="field"><label>{{ __('サブ説明文') }}</label><textarea name="hero_subtitle" rows="2">{{ old('hero_subtitle', $corp['hero_subtitle']) }}</textarea></div>

        <div class="field">
            <label>{{ __('事業・サービス紹介カード（最大 3 項目）') }}</label>
            <div class="grid-3">
                @for($i = 0; $i < 3; $i++)
                    @php $sv = $corp['services'][$i] ?? ['icon' => '✨', 'title' => '', 'desc' => '']; @endphp
                    <div style="background:var(--a-bg);padding:10px;border-radius:8px;border:1px solid var(--a-border);display:grid;gap:6px;">
                        <input type="text" name="services_icon[]" class="input" value="{{ $sv['icon'] ?? '✨' }}" placeholder="{{ __('アイコン絵文字') }}" style="font-size:0.82rem;">
                        <input type="text" name="services_title[]" class="input" value="{{ $sv['title'] ?? '' }}" placeholder="{{ __('事業タイトル') }}" style="font-size:0.82rem;">
                        <textarea name="services_desc[]" rows="2" placeholder="{{ __('説明文') }}" style="font-size:0.8rem;">{{ $sv['desc'] ?? '' }}</textarea>
                    </div>
                @endfor
            </div>
        </div>

        <button type="submit" class="btn btn-primary">{{ __('設定を保存する') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('🏢 コーポレート定番ページ 一括スターター生成') }}</h2>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:12px;">
        {{ __('「会社概要（地図付き）」「事業・サービス紹介（FAQ 付き）」「採用情報」「特定商取引法に基づく表記」の 4 ページを下書きとして一括作成します（既存のスラッグは上書きしません）。') }}
    </p>
    <form action="{{ route('admin.corporate.starter_pages') }}" method="post">
        @csrf
        <button type="submit" class="btn btn-blue">{{ __('定番 4 ページを下書き生成する') }}</button>
        <a href="{{ url('/contact') }}" target="_blank" class="btn btn-ghost" style="margin-left:8px;">{{ __('お問い合わせフォームを確認 ↗') }}</a>
        <a href="{{ url('/news') }}" target="_blank" class="btn btn-ghost" style="margin-left:8px;">{{ __('お知らせ一覧 (/news) を確認 ↗') }}</a>
    </form>
</div>

<div class="card">
    <h2>{{ __('🌐 マルチサイト・ドメイン別設定（1 つの YAP で複数ドメイン運用）') }}</h2>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:12px;">
        {{ __('別のホスト名（例：') }}<code>corp.nl-tech-works.net</code>{{ __('）をこのサーバーへ向けた場合、ドメインごとに「サイト名」「ブログ／コーポレートモード」「適用テーマ」を自動切り替えできます。') }}
    </p>
    <form action="{{ route('admin.corporate.domains.store') }}" method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;align-items:end;margin-bottom:16px;">
        @csrf
        <div class="field" style="margin:0;"><label>{{ __('ホスト名（ドメイン）*') }}</label><input type="text" name="domain" class="input" required placeholder="corp.example.com"></div>
        <div class="field" style="margin:0;"><label>{{ __('サイト名 *') }}</label><input type="text" name="site_title" class="input" required placeholder="{{ __('株式会社〇〇') }}"></div>
        <div class="field" style="margin:0;"><label>{{ __('モード') }}</label><select name="site_mode"><option value="corporate">{{ __('コーポレート') }}</option><option value="blog">{{ __('ブログ') }}</option></select></div>
        <div class="field" style="margin:0;">
            <label>{{ __('適用テーマ（任意）') }}</label>
            <select name="theme_config_id">
                <option value="">{{ __('デフォルトテーマ') }}</option>
                @foreach($themes as $th)
                    <option value="{{ $th->id }}">{{ $th->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">{{ __('ドメインを追加') }}</button>
    </form>

    <table>
        <thead><tr><th>{{ __('ドメイン') }}</th><th>{{ __('サイト名 / モード') }}</th><th>{{ __('適用テーマ') }}</th><th>{{ __('操作') }}</th></tr></thead>
        <tbody>
            @forelse($domains as $d)
                <tr>
                    <td style="font-family:monospace;">{{ $d->domain }}</td>
                    <td><strong>{{ $d->site_title }}</strong> <span class="badge badge-muted">{{ $d->site_mode }}</span></td>
                    <td>{{ $d->themeConfig?->name ?? __('デフォルト') }}</td>
                    <td>
                        <form action="{{ route('admin.corporate.domains.destroy', $d) }}" method="post" onsubmit="return confirm({{ json_encode(__('削除しますか？')) }});">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:var(--a-muted);">{{ __('追加ドメインはまだ登録されていません（現在のメインドメインで動作中）。') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
