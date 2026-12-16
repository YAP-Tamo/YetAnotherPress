@extends('layouts.admin')

@section('title', __('公式サイトに紹介を掲載'))
@section('heading', __('🌟 公式サイト「利用されているサイト」掲載申請'))

@section('content')
@if($isOfficialHost || $pendingReviewCount > 0)
<div class="card" style="margin-bottom:16px;border-color:rgba(245,158,11,0.45);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
    <div>
        <strong>🛡️ {{ __('公式サイト運営者向け：掲載申請の審査キュー') }}</strong>
        <div style="font-size:0.8rem;color:var(--a-muted);">{{ __('外部の YetAnotherPress サイトから届いた掲載申請を承認（11か国語自動翻訳＆公開）または理由付きで却下できます。') }}</div>
    </div>
    <a href="{{ route('admin.showcase.reviews') }}" class="btn btn-warn btn-sm">
        {{ __('審査キューを開く') }} ({{ $pendingReviewCount }})
    </a>
</div>
@endif

{{-- Current Application Status --}}
@if($state['status'] !== '')
<div class="card" style="margin-bottom:18px;border-color:{{ $state['status'] === 'approved' ? '#10b981' : ($state['status'] === 'rejected' ? '#ef4444' : '#38bdf8') }};">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <strong>{{ __('現在の公式サイト掲載ステータス:') }}</strong>
            @if($state['status'] === 'approved')
                <span class="badge badge-ok">✅ {{ __('承認済み・公開中') }}</span>
            @elseif($state['status'] === 'pending')
                <span class="badge badge-blue">🕒 {{ __('審査待ち') }}</span>
            @elseif($state['status'] === 'rejected')
                <span class="badge badge-danger" style="background:rgba(239,68,68,0.18);color:#f87171;">❌ {{ __('却下（修正して再申請できます）') }}</span>
            @elseif($state['status'] === 'withdrawn')
                <span class="badge badge-muted">{{ __('取り下げ済み') }}</span>
            @endif
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <form action="{{ route('admin.showcase.status') }}" method="post" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm">🔄 {{ __('最新ステータスを確認') }}</button>
            </form>
            @if(in_array($state['status'], ['pending', 'approved'], true))
                <form action="{{ route('admin.showcase.withdraw') }}" method="post" style="margin:0;" onsubmit="return confirm({{ json_encode(__('公式サイトからの掲載を取り下げますか？')) }});">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm">{{ __('掲載を取り下げる') }}</button>
                </form>
            @endif
        </div>
    </div>

    @if($state['published_url'])
        <div style="font-size:0.86rem;">
            🎉 {{ __('公式サイト掲載記事:') }} <a href="{{ $state['published_url'] }}" target="_blank" rel="noopener">{{ $state['published_url'] }} ↗</a>
        </div>
    @endif

    @if($state['status'] === 'rejected' && $state['rejection_reason'])
        <div style="margin-top:8px;padding:10px 12px;border-radius:8px;background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.35);font-size:0.84rem;white-space:pre-wrap;">
            <strong>{{ __('公式サイトからの却下理由:') }}</strong><br>{{ $state['rejection_reason'] }}
        </div>
    @endif
</div>
@endif

<div class="card">
    <p style="font-size:0.86rem;color:var(--a-muted);margin-bottom:16px;line-height:1.6;">
        {{ __('あなたのサイトを YetAnotherPress 公式サイト（yetanotherpress.net）の「利用されているサイト」へ無料で紹介掲載できます。Gemini が紹介記事ドラフトを作成し、あなた自身が内容を確認・編集して「OK（申請）」を押すまで送信されません。承認後は日本語を含む全11か国語へ自動翻訳されます。') }}
    </p>

    <form action="{{ route('admin.showcase.submit') }}" method="post" id="showcase-form">
        @csrf
        <div class="grid-2">
            <div class="field">
                <label>{{ __('公開サイトURL *') }}</label>
                <input type="url" name="site_url" id="sc-site-url" class="input" required value="{{ old('site_url', $defaultUrl) }}" placeholder="https://example.com">
            </div>
            <div class="field">
                <label>{{ __('申請言語（海外サイトも母国語で申請可・承認時に11か国語翻訳） *') }}</label>
                <select name="source_lang" id="sc-source-lang" class="input">
                    @foreach($languages as $lc => $linfo)
                        <option value="{{ $lc }}" @selected(old('source_lang', $sourceLang) === $lc)>{{ $linfo['flag'] }} {{ $linfo['native'] }} ({{ $lc }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label>{{ __('サイト名 *') }}</label>
                <input type="text" name="site_title" id="sc-site-title" class="input" required value="{{ old('site_title', $siteTitle) }}">
            </div>
            <div class="field">
                <label>{{ __('キャッチコピー（任意）') }}</label>
                <input type="text" name="site_tagline" id="sc-site-tagline" class="input" value="{{ old('site_tagline', $siteTagline) }}">
            </div>
        </div>

        <div class="field">
            <label>{{ __('アイキャッチ／バナー画像URL（任意・https://）') }}</label>
            <input type="text" name="banner_url" class="input" value="{{ old('banner_url', $bannerUrl) }}" placeholder="https://example.com/storage/uploads/banner.jpg">
        </div>

        <div class="field">
            <label>{{ __('活用している YetAnotherPress の機能') }}</label>
            <div style="display:flex;flex-wrap:wrap;gap:10px;padding:10px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);">
                @foreach($availableFeatures as $fk => $flabel)
                    <label style="display:inline-flex;align-items:center;gap:5px;margin:0;font-size:0.82rem;cursor:pointer;">
                        <input type="checkbox" name="features[]" class="sc-feature-cb" value="{{ $fk }}" @checked(in_array($fk, old('features', $savedFeatures), true))>
                        <span>{{ __($flabel) }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="field">
            <label>{{ __('運営者からのひとこと・アピールポイント（任意）') }}</label>
            <textarea name="owner_note" id="sc-owner-note" rows="2" class="input" placeholder="{{ __('例: レトロPCの実機検証とエミュレータ解説を毎日Geminiの自律投稿で更新しています。') }}">{{ old('owner_note', $state['owner_note']) }}</textarea>
        </div>

        <div style="padding:12px 14px;border-radius:10px;background:var(--a-bg);border:1px solid var(--a-border);margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <div>
                <strong style="font-size:0.9rem;">✨ {{ __('ステップ1: 紹介記事ドラフトを作成') }}</strong>
                <div style="font-size:0.78rem;color:var(--a-muted);">
                    {{ $hasGeminiKey ? __('設定済みの Gemini AI がサイト情報と最新記事から紹介記事を自動執筆します。') : __('Gemini API 未設定のため標準テンプレートを生成します（自由に編集できます）。') }}
                </div>
            </div>
            <button type="button" id="sc-gen-btn" class="btn btn-blue btn-sm" onclick="generateShowcaseDraft()">
                ✨ {{ __('紹介記事ドラフトを生成する') }}
            </button>
        </div>
        <div id="sc-gen-status" style="display:none;font-size:0.82rem;padding:8px 12px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-blue);margin-bottom:14px;"></div>

        <div style="padding-top:12px;border-top:1px solid var(--a-border);">
            <strong style="display:block;font-size:0.95rem;margin-bottom:10px;">📝 {{ __('ステップ2: 紹介内容を確認・編集して最終OKを出す') }}</strong>

            <div class="field">
                <label>{{ __('紹介記事タイトル *') }}</label>
                <input type="text" name="draft_title" id="sc-draft-title" class="input" required value="{{ old('draft_title', $state['draft_title']) }}" placeholder="{{ __('「紹介記事ドラフトを生成する」を押すか、直接入力してください') }}">
            </div>

            <div class="field">
                <label>{{ __('要約・抜粋（任意）') }}</label>
                <input type="text" name="draft_excerpt" id="sc-draft-excerpt" class="input" value="{{ old('draft_excerpt', $state['draft_excerpt']) }}">
            </div>

            <div class="field">
                <label>{{ __('紹介記事本文（Markdown） *') }}</label>
                <textarea name="draft_md" id="sc-draft-md" rows="10" class="input" required style="font-family:ui-monospace,monospace;font-size:0.84rem;">{{ old('draft_md', $state['draft_md']) }}</textarea>
            </div>

            <div class="field" style="padding:12px 14px;border-radius:8px;background:rgba(46,229,168,0.08);border:1px solid rgba(46,229,168,0.35);">
                <label style="display:flex;align-items:flex-start;gap:8px;margin:0;cursor:pointer;font-weight:700;color:var(--a-text);">
                    <input type="checkbox" name="owner_approved" value="1" required style="margin-top:3px;">
                    <span>{{ __('上記の紹介記事内容を確認し、YetAnotherPress 公式サイト（yetanotherpress.net）への掲載・11か国語翻訳公開に同意して申請します。（所有権確認のため /.well-known/yap-showcase-verify.txt が一時的に自動応答します）') }}</span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary">🚀 {{ __('この内容でOK — 公式サイトへ掲載申請する') }}</button>
        </div>
    </form>
</div>

<script>
const SC_GEN_URL = @json(route('admin.showcase.generate_draft'));
const SC_CSRF = document.querySelector('meta[name="csrf-token"]').content;

async function generateShowcaseDraft() {
    const btn = document.getElementById('sc-gen-btn');
    const st = document.getElementById('sc-gen-status');
    btn.disabled = true;
    st.style.display = 'block';
    st.textContent = @json(__('紹介記事ドラフトを生成中...（10〜20秒ほどお待ちください）'));

    const features = Array.from(document.querySelectorAll('.sc-feature-cb:checked')).map(el => el.value);
    try {
        const res = await fetch(SC_GEN_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': SC_CSRF,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                site_url: document.getElementById('sc-site-url').value,
                site_title: document.getElementById('sc-site-title').value,
                site_tagline: document.getElementById('sc-site-tagline').value,
                source_lang: document.getElementById('sc-source-lang').value,
                owner_note: document.getElementById('sc-owner-note').value,
                features: features
            })
        });
        const d = await res.json();
        if (!res.ok || !d.ok) {
            throw new Error(d.message || 'Generation failed');
        }
        document.getElementById('sc-draft-title').value = d.draft_title || '';
        document.getElementById('sc-draft-excerpt').value = d.draft_excerpt || '';
        document.getElementById('sc-draft-md').value = d.draft_md || '';
        st.textContent = d.used_ai
            ? @json(__('✨ Gemini が紹介記事ドラフトを生成しました！内容を確認・必要に応じて編集のうえ、同意チェックを入れて申請してください。'))
            : @json(__('📝 標準テンプレートからドラフトを生成しました！内容を確認・編集のうえ申請してください。'));
    } catch (e) {
        st.textContent = @json(__('生成に失敗しました: ')) + e.message;
    } finally {
        btn.disabled = false;
    }
}
</script>
@endsection
