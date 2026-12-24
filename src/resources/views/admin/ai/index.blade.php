@extends('layouts.admin')

@section('title', __('AI 設定 (Gemini)'))
@section('heading', __('AI 設定（Gemini API / Nano Banana 連携）'))

@section('content')
<div class="card">
    <h2>{{ __('Gemini API キー・モデル設定') }}</h2>
    <p style="font-size:0.86rem;color:var(--a-muted);margin-bottom:16px;">
        Google AI Studio（<a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">aistudio.google.com/apikey</a>{{ __('）で取得した') }} <strong>{{ __('Gemini API キー') }}</strong> {{ __('を登録すると、記事編集画面からワンクリックで「記事チェック」「内容を盛る（肉付け）」「タイトル・抜粋・タグ自動生成」が利用できます。') }}<br>
        {{ __('※ API キーは暗号化して安全に保存されます。API キー未設定のままでも、記事編集画面の「プロンプトをコピー（Web版 Gemini 用）」機能は無料でご利用いただけます。') }}
    </p>

    <div style="margin-bottom:16px;padding:10px 14px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);font-size:0.86rem;">
        {{ __('現在の API キー状態：') }}
        @if($ai['has_api_key'])
            <span class="badge badge-ok">{{ __('設定済み') }}</span>
            <code style="margin-left:8px;color:var(--a-muted);">{{ $ai['masked_key'] }}</code>
        @else
            <span class="badge badge-warn">{{ __('未設定（コピペ連携モードで動作中）') }}</span>
        @endif
    </div>

    <form action="{{ route('admin.ai.settings') }}" method="post">
        @csrf
        <div class="field">
            <label>{{ __('Gemini API キー（変更する場合のみ入力）') }}</label>
            <input type="password" name="gemini_api_key" class="input" autocomplete="new-password" placeholder="AIza...">
            @if($ai['has_api_key'])
                <label style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-size:0.82rem;color:var(--a-badge-danger-text);cursor:pointer;">
                    <input type="checkbox" name="clear_api_key" value="1"> {{ __('登録済みの API キーを削除して未設定に戻す') }}
                </label>
            @endif
        </div>

        @php
            $textModels = [
                'gemini-3.5-flash-lite' => __('Gemini 3.5 Flash Lite（おすすめ・高速＆低コスト）'),
                'gemini-3.5-flash' => __('Gemini 3.5 Flash（バランス重視）'),
                'gemini-3.8-flash' => __('Gemini 3.8 Flash（最新 Flash）'),
                'gemini-flash-latest' => __('Gemini Flash Latest（常に最新 Flash）'),
                'gemini-pro-latest' => __('Gemini Pro Latest（高品質・長文向け）'),
                'gemini-3.1-pro-preview' => 'Gemini 3.1 Pro Preview',
            ];
            $curTextModel = old('gemini_text_model', $ai['text_model']);
            if ($curTextModel && !array_key_exists($curTextModel, $textModels)) {
                $textModels = [$curTextModel => $curTextModel . __('（現在の設定）')] + $textModels;
            }

            $imageModels = [
                'gemini-3.1-flash-image' => __('Nano Banana 2（おすすめ・約6円/枚）'),
                'gemini-3.1-flash-lite-image' => __('Nano Banana 2 Lite（高速＆低コスト）'),
                'gemini-nano-banana-3' => __('Nano Banana 3（最新・高品質）'),
                'gemini-3-pro-image' => __('Nano Banana Pro（最高品質・約21円/枚）'),
            ];
            $curImageModel = old('gemini_image_model', $ai['image_model']);
            if ($curImageModel && !array_key_exists($curImageModel, $imageModels)) {
                $imageModels = [$curImageModel => $curImageModel . __('（現在の設定）')] + $imageModels;
            }
        @endphp

        <div class="grid-3">
            <div class="field">
                <label>{{ __('文章生成モデル（記事チェック・肉付け・タグ生成）') }}</label>
                <select name="gemini_text_model" required>
                    @foreach($textModels as $mId => $mLabel)
                        <option value="{{ $mId }}" @selected($curTextModel === $mId)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>{{ __('画像生成モデル（Nano Banana）') }}</label>
                <select name="gemini_image_model" required>
                    @foreach($imageModels as $mId => $mLabel)
                        <option value="{{ $mId }}" @selected($curImageModel === $mId)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>{{ __('料金表示通貨（USD 基準換算）') }}</label>
                @php $curMode = old('gemini_display_currency', $ai['currency']['mode'] ?? 'AUTO'); @endphp
                <select name="gemini_display_currency">
                    <option value="AUTO" @selected($curMode === 'AUTO')>🌐 {{ __('自動（管理画面の言語に合わせる:') }} {{ $ai['currency']['code'] ?? 'USD' }}）</option>
                    @foreach(($ai['currencies'] ?? []) as $cCode => $cMeta)
                        <option value="{{ $cCode }}" @selected($curMode === $cCode)>{{ $cMeta['label'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="field" style="max-width:420px;">
            <label>{{ __('換算レート（1 USD あたり / 空欄時は各通貨の標準レートを自動適用）') }}</label>
            <input type="number" name="gemini_currency_rate" class="input" min="0.01" max="100000" step="0.01"
                   value="{{ old('gemini_currency_rate', $ai['currency']['custom_rate'] ?? '') }}"
                   placeholder="{{ __('自動:') }} 1 USD = {{ $ai['currency']['default_rate'] ?? 1 }} {{ $ai['currency']['code'] ?? 'USD' }}">
        </div>

        <div class="field">
            <label style="display:inline-flex;align-items:center;gap:8px;color:var(--a-text);cursor:pointer;">
                <input type="checkbox" name="auto_translate_site_on_change" value="1" @checked($autoTranslateSite ?? false)>
                {{ __('テーマ公開時などに、翻訳済みの他言語サイト設定（メニュー・プロフィール・カテゴリー等）を自動で再翻訳する') }}
            </label>
        </div>

        @if($ai['has_api_key'])
        <div class="field" style="padding:12px 14px;border-radius:8px;background:var(--a-bg);border:1px solid rgba(46,229,168,0.4);">
            <label style="display:inline-flex;align-items:center;gap:8px;color:var(--a-text);cursor:pointer;font-weight:700;margin-bottom:8px;">
                <input type="checkbox" name="auto_translate_post_on_publish" value="1" @checked($autoTranslatePost ?? false)>
                {{ __('🌐 記事・固定ページの公開時に、自動で他言語の翻訳版を作成する（既定ON/OFF）') }}
            </label>
            <div style="font-size:0.78rem;color:var(--a-muted);margin-bottom:8px;">
                {{ __('APIキー設定済みの場合に有効です。投稿画面側でも記事ごとにON/OFFを切り替えられます。対象言語が未選択の場合は、執筆言語以外の全言語へ自動翻訳します。') }}
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                @foreach($languages ?? [] as $lc => $linfo)
                    <label style="display:inline-flex;align-items:center;gap:4px;margin:0;font-size:0.8rem;color:var(--a-text);cursor:pointer;">
                        <input type="checkbox" name="auto_translate_post_langs[]" value="{{ $lc }}" @checked(in_array($lc, $autoTranslateLangs ?? [], true))>
                        {{ $linfo['flag'] }} {{ $linfo['native'] }} ({{ $lc }})
                    </label>
                @endforeach
            </div>
        </div>
        @endif

        <div id="public-lang-switcher" class="field" style="padding:14px 16px;border-radius:10px;background:var(--a-bg);border:1px solid var(--a-border);">
            <label style="font-size:0.9rem;font-weight:700;color:var(--a-text);margin-bottom:6px;">
                {{ __('🌐 公開サイトの言語セレクタ表示設定') }}
            </label>
            <div style="font-size:0.78rem;color:var(--a-muted);margin-bottom:10px;">
                {{ __('日本語のみ（単一言語）のサイトでは言語セレクタを非表示に、母国語＋英語など一部言語のみ運用している場合は対象言語だけを選択肢に表示できます。') }}
            </div>
            @php
                $curLangMode = $publicLangMode ?? 'auto';
                $defLang = \App\Services\TranslationService::defaultLang();
                $activePub = $activePublicLangs ?? [];
            @endphp
            <div style="display:grid;gap:6px;margin-bottom:10px;">
                <label style="display:flex;align-items:center;gap:8px;margin:0;color:var(--a-text);cursor:pointer;font-size:0.84rem;">
                    <input type="radio" name="public_lang_switcher_mode" value="auto" @checked($curLangMode === 'auto') onchange="togglePublicLangCustom()">
                    <span><strong>{{ __('自動（おすすめ）') }}</strong> — {{ __('母国語＋翻訳済みの言語のみ表示（単一言語サイトなら自動非表示）') }}</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;margin:0;color:var(--a-text);cursor:pointer;font-size:0.84rem;">
                    <input type="radio" name="public_lang_switcher_mode" value="custom" @checked($curLangMode === 'custom') onchange="togglePublicLangCustom()">
                    <span><strong>{{ __('手動で言語を選ぶ') }}</strong> — {{ __('下でチェックした言語だけを表示（母国語のみなら非表示）') }}</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;margin:0;color:var(--a-text);cursor:pointer;font-size:0.84rem;">
                    <input type="radio" name="public_lang_switcher_mode" value="hidden" @checked($curLangMode === 'hidden') onchange="togglePublicLangCustom()">
                    <span><strong>{{ __('完全に非表示') }}</strong> — {{ __('公開ヘッダーの言語セレクタを常に消す（単一言語サイト向け）') }}</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;margin:0;color:var(--a-text);cursor:pointer;font-size:0.84rem;">
                    <input type="radio" name="public_lang_switcher_mode" value="all" @checked($curLangMode === 'all') onchange="togglePublicLangCustom()">
                    <span><strong>{{ __('全11か国語を常に表示') }}</strong></span>
                </label>
            </div>
            <div id="public-lang-custom-box" style="display:{{ $curLangMode === 'custom' ? 'flex' : 'none' }};flex-wrap:wrap;gap:8px;padding:10px 12px;border-radius:8px;background:var(--a-panel);border:1px solid var(--a-border);margin-bottom:10px;">
                @foreach($languages ?? [] as $lc => $linfo)
                    @php $isDef = ($lc === $defLang); @endphp
                    <label style="display:inline-flex;align-items:center;gap:4px;margin:0;font-size:0.8rem;color:var(--a-text);cursor:{{ $isDef ? 'default' : 'pointer' }};opacity:{{ $isDef ? '0.85' : '1' }};">
                        <input type="checkbox" name="public_enabled_langs[]" value="{{ $lc }}" @checked($isDef || in_array($lc, $publicEnabledLangs ?? [], true)) @if($isDef) onclick="return false;" @endif>
                        {{ $linfo['flag'] }} {{ $linfo['native'] }} ({{ $lc }})@if($isDef) [{{ __('母国語') }}]@endif
                    </label>
                @endforeach
            </div>
            <div style="font-size:0.78rem;color:var(--a-muted);">
                {{ __('現在の公開表示:') }}
                @if(count($activePub) <= 1)
                    <span class="badge badge-muted">{{ __('言語セレクタ非表示（単一言語のみ）') }}</span>
                @else
                    @foreach($activePub as $alc => $ainfo)
                        <span class="badge badge-ok" style="margin-right:3px;">{{ $ainfo['flag'] }} {{ $alc }}</span>
                    @endforeach
                @endif
            </div>
        </div>
        <script>
        function togglePublicLangCustom() {
            var sel = document.querySelector('input[name="public_lang_switcher_mode"]:checked');
            var box = document.getElementById('public-lang-custom-box');
            if (box && sel) box.style.display = sel.value === 'custom' ? 'flex' : 'none';
        }
        </script>

        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <button type="submit" class="btn btn-primary">{{ __('設定を保存する') }}</button>
        </div>
    </form>

    @if($ai['has_api_key'])
        <form action="{{ route('admin.ai.test') }}" method="post" style="margin-top:12px;">
            @csrf
            <button type="submit" class="btn btn-blue btn-sm">{{ __('Gemini API へテスト接続') }}</button>
        </form>
    @endif
</div>

<div class="card" style="border-color:rgba(46,229,168,0.45);">
    <h2>{{ __('🌐 サイト全体の多言語翻訳（タイトル・メニュー・プロフィール・カテゴリー・配布一覧）') }}</h2>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:12px;">
        {{ __('記事以外のテキスト（サイト名・キャッチフレーズ・右上プロフィール・ナビゲーションメニュー・カテゴリー名・配布ファイル説明）を 1 言語あたり 1 リクエスト（目安 約0.03〜0.05円）でまとめて AI 翻訳してキャッシュします。') }}
    </p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:8px;margin-bottom:12px;">
        @foreach($languages ?? [] as $lc => $linfo)
            @continue($lc === 'ja')
            @php
                $st = ($siteTranslations ?? collect())->get($lc);
                $isFresh = $st && $st->source_hash === ($currentSiteHash ?? '');
            @endphp
            <div style="padding:9px 10px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);font-size:0.82rem;">
                <label style="display:flex;align-items:center;gap:6px;margin:0;color:var(--a-text);cursor:pointer;">
                    <input type="checkbox" class="site-tr-chk" value="{{ $lc }}" @checked(!$isFresh)>
                    <span>{{ $linfo['flag'] }} {{ $linfo['native'] }} ({{ $lc }})</span>
                </label>
                <div id="site-tr-st-{{ $lc }}" style="margin-top:5px;font-size:0.74rem;">
                    @if($isFresh)
                        <span class="badge badge-ok">{{ __('最新') }}</span>
                        <a href="/{{ $lc }}" target="_blank" style="margin-left:4px;">/{{ $lc }} ↗</a>
                    @elseif($st)
                        <span class="badge badge-warn">{{ __('原文更新あり') }}</span>
                        <a href="/{{ $lc }}" target="_blank" style="margin-left:4px;">/{{ $lc }} ↗</a>
                    @else
                        <span style="color:var(--a-muted);">{{ __('未翻訳') }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <button type="button" id="site-tr-btn" class="btn btn-primary btn-sm" onclick="runSiteBatchTranslate()" @disabled(empty($ai['has_api_key']))>{{ __('🌐 選択した言語へサイト全体を一括翻訳') }}</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="document.querySelectorAll('.site-tr-chk').forEach(c=>{{ __('c.checked=true)">全 9 言語を選択') }}</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="document.querySelectorAll('.site-tr-chk').forEach(c=>{{ __('c.checked=false)">選択解除') }}</button>
    </div>
    <div id="site-tr-progress" style="display:none;margin-top:10px;padding:8px 12px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-accent);font-size:0.82rem;"></div>
</div>

<div class="card">
    <h2>{{ __('💰 今月の Gemini API 推定利用料（従量課金目安）') }}</h2>
    @php $aiCur = $ai['currency'] ?? ['code' => 'USD', 'symbol' => '$', 'rate' => 1.0, 'decimals' => 4, 'is_usd' => true]; @endphp
    <p style="font-size:0.82rem;color:var(--a-muted);margin-bottom:14px;">
        @if($aiCur['is_usd'])
            {{ __('※ Google AI Studio の無料枠（Free Tier）でお使いの場合は実際の請求は $0 です。以下は有料従量課金（Pay-as-you-go）時の USD 基準参考目安です。') }}
        @else
            {{ __('※ Google AI Studio の無料枠（Free Tier）でお使いの場合は実際の請求は 0 です。以下は有料従量課金（Pay-as-you-go）時の参考目安（USD 基準 / 1 USD =') }} {{ $aiCur['rate'] }} {{ $aiCur['code'] }}）{{ __('です。') }}
        @endif
    </p>
    <div class="grid-3" style="margin-bottom:16px;">
        <div style="background:var(--a-bg);border:1px solid var(--a-border);border-radius:10px;padding:14px;">
            <div style="font-size:0.78rem;color:var(--a-muted);">{{ __('今月の推定合計') }} ({{ $aiCur['code'] }})</div>
            <div style="font-size:1.45rem;font-weight:800;color:var(--a-accent);margin-top:4px;">
                {{ $ai['monthly']['local_formatted'] ?? ('$' . number_format($ai['monthly']['usd'], 4)) }}
            </div>
            @if(!$aiCur['is_usd'])
                <div style="font-size:0.75rem;color:var(--a-muted);">(${{ number_format($ai['monthly']['usd'], 5) }} USD)</div>
            @else
                <div style="font-size:0.75rem;color:var(--a-muted);">USD (Pay-as-you-go est.)</div>
            @endif
        </div>
        <div style="background:var(--a-bg);border:1px solid var(--a-border);border-radius:10px;padding:14px;">
            <div style="font-size:0.78rem;color:var(--a-muted);">{{ __('今月の実行回数') }}</div>
            <div style="font-size:1.45rem;font-weight:800;margin-top:4px;">{{ number_format($ai['monthly']['calls']) }} {{ __('回') }}</div>
            <div style="font-size:0.75rem;color:var(--a-muted);">{{ __('現在モデル:') }} {{ $ai['text_model'] }}</div>
        </div>
        <div style="background:var(--a-bg);border:1px solid var(--a-border);border-radius:10px;padding:14px;">
            <div style="font-size:0.78rem;color:var(--a-muted);">{{ __('今月の合計トークン') }}</div>
            <div style="font-size:1.25rem;font-weight:800;margin-top:4px;">
                {{ number_format($ai['monthly']['input_tokens'] + $ai['monthly']['output_tokens']) }}
            </div>
            <div style="font-size:0.74rem;color:var(--a-muted);">
                {{ __('入力') }} {{ number_format($ai['monthly']['input_tokens']) }} {{ __('/ 出力') }} {{ number_format($ai['monthly']['output_tokens']) }}
            </div>
        </div>
    </div>

    @if(isset($recentLogs) && $recentLogs->isNotEmpty())
        <h3 style="font-size:0.92rem;margin-bottom:10px;">{{ __('直近の利用履歴（最新 20 件）') }}</h3>
        <table>
            <thead>
                <tr><th>{{ __('日時') }}</th><th>{{ __('操作') }}</th><th>{{ __('モデル') }}</th><th>{{ __('トークン（入力 / 出力）') }}</th><th>{{ __('推定料金') }}</th></tr>
            </thead>
            <tbody>
                @foreach($recentLogs as $log)
                    <tr>
                        <td style="color:var(--a-muted);">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                        <td>{{ $log->action }}</td>
                        <td style="font-family:monospace;font-size:0.8rem;">{{ $log->model }}</td>
                        <td style="font-size:0.82rem;">{{ number_format($log->input_tokens) }} / {{ number_format($log->output_tokens) }}</td>
                        <td style="font-weight:700;color:var(--a-accent);">
                            {{ \App\Services\GeminiService::formatCost((float) $log->estimated_usd, $aiCur) }}
                            @if(!$aiCur['is_usd'])
                                <span style="font-size:0.74rem;color:var(--a-muted);font-weight:400;">(${{ number_format($log->estimated_usd, 5) }})</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p style="font-size:0.84rem;color:var(--a-muted);">{{ __('まだ API の利用履歴はありません。') }}</p>
    @endif
</div>
@endsection

@push('scripts')
<script>
async function runSiteBatchTranslate() {
    const langs = Array.from(document.querySelectorAll('.site-tr-chk:checked')).map(c => c.value);
    const prog = document.getElementById('site-tr-progress');
    const btn = document.getElementById('site-tr-btn');
    if (langs.length === 0) {
        prog.style.display = 'block';
        prog.textContent = @json(__('翻訳したい言語にチェックを入れてください。'));
        return;
    }
    btn.disabled = true;
    prog.style.display = 'block';
    let ok = 0;
    let totalJpy = 0;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    for (let i = 0; i < langs.length; i++) {
        const lang = langs[i];
        prog.textContent = `${@json(__('⏳ サイト全体を翻訳中 ('))}${i + 1} / ${langs.length}): ${lang} ...`;
        const stEl = document.getElementById('site-tr-st-' + lang);
        if (stEl) stEl.innerHTML = @json(__('<span class="badge badge-warn">翻訳中...</span>'));

        try {
            const res = await fetch('{{ route("admin.ai.translate_site") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ lang })
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                ok++;
                if (data.usage?.jpy) totalJpy += Number(data.usage.jpy);
                if (stEl) stEl.innerHTML = `<span class="badge badge-ok">${@json(__('最新'))}</span> <a href="/${lang}" target="_blank" style="margin-left:4px;">/${lang} ↗</a>`;
            } else {
                if (stEl) stEl.innerHTML = @json(__('<span class="badge badge-danger">失敗</span>'));
            }
        } catch (e) {
            if (stEl) stEl.innerHTML = @json(__('<span class="badge badge-danger">通信エラー</span>'));
        }
    }

    prog.textContent = `${@json(__('✅ 完了！'))} ${ok} / ${langs.length} ${@json(__('言語のサイト翻訳を更新しました（合計目安: 約'))} ${totalJpy.toFixed(2)} ${@json(__('円）。'))}`;
    btn.disabled = false;
}
</script>
@endpush
