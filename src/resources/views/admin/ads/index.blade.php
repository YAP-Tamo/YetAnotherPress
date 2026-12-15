@extends('layouts.admin')

@section('title', __('広告管理 (Ads)'))
@section('heading', __('広告管理（Google AdSense / 各種 ASP・アフィリエイト・ads.txt）'))

@section('content')
<div class="card">
    <h2>{{ __('全体設定（マスタースイッチ・Google AdSense・ads.txt・CSP 連動）') }}</h2>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:14px;">
        {{ __('広告を有効にすると、選択した広告会社（Google AdSense / A8.net / もしも / Amazon / 楽天 / 忍者AdMax 等）の公式ドメインだけが自動で CSP（セキュリティヘッダー）に許可されます。') }}
    </p>

    <form action="{{ route('admin.ads.settings') }}" method="post">
        @csrf
        <div style="display:flex;gap:18px;flex-wrap:wrap;margin-bottom:14px;padding:12px 14px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);">
            <label style="display:inline-flex;align-items:center;gap:8px;margin:0;color:var(--a-text);font-weight:700;cursor:pointer;">
                <input type="checkbox" name="ads_enabled" value="1" @checked($adSettings['enabled'])>
                {{ __('サイト全体で広告配信を有効にする') }}
            </label>
            <label style="display:inline-flex;align-items:center;gap:8px;margin:0;color:var(--a-text);cursor:pointer;">
                <input type="checkbox" name="adsense_auto_ads" value="1" @checked($adSettings['adsense_auto_ads'])>
                {{ __('Google AdSense 自動広告スクリプトを &lt;head&gt; に挿入') }}
            </label>
            <label style="display:inline-flex;align-items:center;gap:8px;margin:0;color:var(--a-text);cursor:pointer;">
                <input type="checkbox" name="ads_show_pr_notice" value="1" @checked($adSettings['show_pr_notice'])>
                {{ __('ステマ規制 PR 表記（10か国語対応）を記事上部に自動表示') }}
            </label>
        </div>

        <div class="grid-2">
            <div class="field">
                <label>{{ __('Google AdSense パブリッシャー ID（任意）') }}</label>
                <input type="text" name="adsense_client_id" class="input" value="{{ old('adsense_client_id', $adSettings['adsense_client_id']) }}" placeholder="ca-pub-1234567890123456" style="font-family:monospace;">
            </div>
            <div class="field">
                <label>{{ __('追加 CSP 許可ドメイン（他社 ASP 用・任意・スペース/改行区切り）') }}</label>
                <input type="text" name="ads_csp_extra_domains" class="input" value="{{ old('ads_csp_extra_domains', $adSettings['csp_extra_domains']) }}" placeholder="https://example-ad-network.com">
            </div>
        </div>

        <div class="field">
            <label><code>/ads.txt</code> {{ __('の内容（') }}<a href="{{ url('/ads.txt') }}" target="_blank">{{ __('/ads.txt を確認 ↗') }}</a>）</label>
            <textarea name="ads_txt_content" rows="3" style="font-family:ui-monospace,monospace;font-size:0.82rem;" placeholder="google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0">{{ old('ads_txt_content', $adSettings['ads_txt']) }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary">{{ __('広告全体設定を保存する') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('新しい広告ユニットを追加') }}</h2>
    <form action="{{ route('admin.ads.store') }}" method="post">
        @csrf
        <div class="grid-4">
            <div class="field">
                <label>{{ __('管理名 *') }}</label>
                <input type="text" name="name" class="input" required placeholder="{{ __('例: AdSense 記事中ディスプレイ') }}">
            </div>
            <div class="field">
                <label>{{ __('広告会社（プロバイダー）') }}</label>
                <select name="provider">
                    @foreach($providers as $pk => $pl)
                        <option value="{{ $pk }}">{{ __($pl) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>{{ __('配置スロット') }}</label>
                <select name="placement">
                    @foreach($placements as $plk => $pll)
                        <option value="{{ $plk }}">{{ __($pll) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>{{ __('表示重み（ローテーション比率）') }}</label>
                <input type="number" name="weight" class="input" min="1" max="1000" value="100">
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label>{{ __('表示対象言語（未選択＝全 10 言語に表示）') }}</label>
                <div style="display:flex;flex-wrap:wrap;gap:8px;padding:8px;background:var(--a-bg);border:1px solid var(--a-border);border-radius:8px;">
                    @foreach($languages as $lc => $li)
                        <label style="display:inline-flex;align-items:center;gap:4px;margin:0;font-size:0.78rem;color:var(--a-text);cursor:pointer;">
                            <input type="checkbox" name="target_langs[]" value="{{ $lc }}"> {{ $li['flag'] }} {{ $lc }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="field">
                <label>{{ __('表示対象カテゴリー（未選択＝全カテゴリーに表示）') }}</label>
                <div style="display:flex;flex-wrap:wrap;gap:8px;padding:8px;background:var(--a-bg);border:1px solid var(--a-border);border-radius:8px;">
                    @foreach($categories as $cat)
                        <label style="display:inline-flex;align-items:center;gap:4px;margin:0;font-size:0.78rem;color:var(--a-text);cursor:pointer;">
                            <input type="checkbox" name="target_categories[]" value="{{ $cat->slug }}"> {{ $cat->name }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="field">
            <label>{{ __('広告タグ（HTML / JavaScript コード）*') }}</label>
            <textarea name="code_html" rows="4" required style="font-family:ui-monospace,monospace;font-size:0.82rem;" placeholder="{{ __('Google AdSense / A8.net / Amazon 等から発行された広告コードを貼り付け...') }}"></textarea>
        </div>

        <button type="submit" class="btn btn-primary">{{ __('広告ユニットを追加') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('登録済み広告ユニット一覧') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('名前 / ショートコード') }}</th>
                <th>{{ __('会社 / 配置スロット') }}</th>
                <th>{{ __('出し分け条件 / 重み') }}</th>
                <th>{{ __('状態') }}</th>
                <th>{{ __('操作') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($units as $u)
                <tr>
                    <td>
                        <strong>{{ $u->name }}</strong>
                        <div style="font-family:monospace;font-size:0.76rem;color:var(--a-accent);">[[ad:{{ $u->id }}]]</div>
                    </td>
                    <td>
                        <div>{{ $providers[$u->provider] ?? $u->provider }}</div>
                        <div style="font-size:0.76rem;color:var(--a-muted);">{{ $placements[$u->placement] ?? $u->placement }}</div>
                    </td>
                    <td style="font-size:0.78rem;">
                        <div>{{ __('言語:') }} {{ !empty($u->target_langs) ? implode(', ', $u->target_langs) : __('すべて') }}</div>
                        <div>{{ __('カテゴリ:') }} {{ !empty($u->target_categories) ? implode(', ', $u->target_categories) : __('すべて') }}</div>
                        <div style="color:var(--a-muted);">{{ __('重み:') }} {{ $u->weight }}</div>
                    </td>
                    <td>
                        <span class="badge {{ $u->is_active ? 'badge-ok' : 'badge-muted' }}">{{ $u->is_active ? __('配信中') : __('停止中') }}</span>
                    </td>
                    <td style="display:flex;gap:6px;flex-wrap:wrap;">
                        <form action="{{ route('admin.ads.toggle', $u) }}" method="post">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm">{{ $u->is_active ? __('停止') : __('有効化') }}</button>
                        </form>
                        <form action="{{ route('admin.ads.destroy', $u) }}" method="post" onsubmit="return confirm({{ json_encode(__('この広告ユニットを削除しますか？')) }});">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:var(--a-muted);">{{ __('まだ広告ユニットは登録されていません。') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
