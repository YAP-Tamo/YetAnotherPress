@extends('layouts.admin')

@section('title', __('サイト出力・インポート（テンプレートパック）'))
@section('page_title', __('📦 サイト出力・インポート（テンプレートパック）'))

@section('content')
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start;">

    {{-- EXPORT CARD --}}
    <div class="card">
        <div class="card-title">{{ __('📤 サイトをパッケージ出力（エクスポート）') }}</div>
        <p style="font-size:0.84rem;color:var(--a-muted);margin-top:0;line-height:1.65;">
            {{ __('現在のデザイン・設定・記事・画像を1つの安全なZIPファイル（.yap-pack.zip）にまとめて書き出します。APIキー・パスワード・個人情報・予約履歴は自動的に除外されます。') }}
        </p>

        <form method="POST" action="{{ route('admin.packages.export') }}">
            @csrf
            <div class="field">
                <label>{{ __('パック名') }}</label>
                <input type="text" name="pack_name" class="input" value="{{ old('pack_name', $siteTitle) }}" required>
            </div>
            <div class="field">
                <label>{{ __('メモ・説明（任意）') }}</label>
                <input type="text" name="pack_description" class="input" placeholder="{{ __('例: 医院向け白基調テンプレート v1.0') }}">
            </div>

            <div class="field">
                <label>{{ __('出力モードを選択') }}</label>
                <div style="display:flex;flex-direction:column;gap:8px;margin-top:6px;">
                    <label style="display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--a-border);border-radius:10px;cursor:pointer;">
                        <input type="radio" name="preset" value="design_only" onchange="toggleCustomBoxes(false)">
                        <span>
                            <strong>{{ __('① デザイン・構成のみ（軽量）') }}</strong><br>
                            <small style="color:var(--a-muted);">{{ __('テーマ配色・レイアウト・コーポレート構成・ヒーロー画像のみ出力。記事は含めません。') }}</small>
                        </span>
                    </label>
                    <label style="display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--a-border);border-radius:10px;cursor:pointer;">
                        <input type="radio" name="preset" value="template" checked onchange="toggleCustomBoxes(false)">
                        <span>
                            <strong>{{ __('② 業種テンプレート配布パック（おすすめ）') }}</strong><br>
                            <small style="color:var(--a-muted);">{{ __('デザイン＋コーポレート設定＋予約枠定義＋記事・固定ページ＋使用画像をすべて同梱。') }}</small>
                        </span>
                    </label>
                    <label style="display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--a-border);border-radius:10px;cursor:pointer;">
                        <input type="radio" name="preset" value="full" onchange="toggleCustomBoxes(false)">
                        <span>
                            <strong>{{ __('③ サイト丸ごと移行パック（フル）') }}</strong><br>
                            <small style="color:var(--a-muted);">{{ __('②のすべてに加え、全11言語の翻訳データもすべて同梱します。') }}</small>
                        </span>
                    </label>
                    <label style="display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--a-border);border-radius:10px;cursor:pointer;">
                        <input type="radio" name="preset" value="custom" onchange="toggleCustomBoxes(true)">
                        <span>
                            <strong>{{ __('④ カスタム選択') }}</strong><br>
                            <small style="color:var(--a-muted);">{{ __('含める項目を個別にチェックして出力します。') }}</small>
                        </span>
                    </label>
                </div>
            </div>

            <div id="custom-export-boxes" style="display:none;padding:12px;border:1px dashed var(--a-border);border-radius:10px;margin-bottom:14px;font-size:0.84rem;">
                <label style="display:block;margin-bottom:6px;"><input type="checkbox" name="include_theme" value="1" checked> {{ __('テーマ設定（配色・フォント・レイアウト）') }}</label>
                <label style="display:block;margin-bottom:6px;"><input type="checkbox" name="include_settings" value="1" checked> {{ __('サイト基本設定＆コーポレート設定（機密除外）') }}</label>
                <label style="display:block;margin-bottom:6px;"><input type="checkbox" name="include_posts" value="1" checked> {{ __('記事・固定ページ・カテゴリ・タグ') }}</label>
                <label style="display:block;margin-bottom:6px;"><input type="checkbox" name="include_translations" value="1"> {{ __('多言語翻訳データ') }}</label>
                <label style="display:block;margin-bottom:6px;"><input type="checkbox" name="include_reservations" value="1" checked> {{ __('予約メニュー枠定義（個人情報なし）') }}</label>
                <label style="display:block;"><input type="checkbox" name="include_assets" value="1" checked> {{ __('参照している画像ファイル（assets/）') }}</label>
            </div>

            <button type="submit" class="btn btn-primary">{{ __('📥 .yap-pack.zip をダウンロード') }}</button>
        </form>
    </div>

    {{-- IMPORT CARD --}}
    <div class="card">
        <div class="card-title">{{ __('📥 パッケージをインポート（適用）') }}</div>
        <p style="font-size:0.84rem;color:var(--a-muted);margin-top:0;line-height:1.65;">
            {{ __('公式サイト配布の業種テンプレートや、他サイトから書き出した .yap-pack.zip をアップロードします。ZIPの安全性検証と中身プレビューを確認してから適用できます。') }}
        </p>

        @if(!empty($pending))
            @php
                $m = $pending['info']['manifest'] ?? [];
                $counts = $m['counts'] ?? [];
            @endphp
            <div style="background:rgba(16,185,129,0.08);border:1px solid var(--a-green);border-radius:12px;padding:14px 16px;margin-bottom:16px;">
                <div style="font-weight:800;margin-bottom:8px;color:var(--a-green);">{{ __('✅ パッケージ検証OK — 内容プレビュー') }}</div>
                <div style="font-size:0.84rem;line-height:1.75;">
                    <div><strong>{{ __('ファイル名') }}:</strong> {{ $pending['original_name'] }}</div>
                    <div><strong>{{ __('パック名') }}:</strong> {{ $m['pack_name'] ?? '-' }}</div>
                    @if(!empty($m['pack_description']))
                        <div><strong>{{ __('説明') }}:</strong> {{ $m['pack_description'] }}</div>
                    @endif
                    <div><strong>{{ __('テーマ') }}:</strong> {{ $pending['info']['theme_name'] ?? __('なし') }}</div>
                    <div>
                        <strong>{{ __('収録データ') }}:</strong>
                        {{ __('記事') }} {{ $counts['posts'] ?? 0 }} /
                        {{ __('固定ページ') }} {{ $counts['pages'] ?? 0 }} /
                        {{ __('翻訳') }} {{ $counts['translations'] ?? 0 }} /
                        {{ __('予約枠') }} {{ $counts['reservations'] ?? 0 }} /
                        {{ __('画像') }} {{ $counts['assets'] ?? 0 }}
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.packages.apply') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $pending['token'] }}">
                <div class="field">
                    <label>{{ __('適用モードを選択') }}</label>
                    <div style="display:flex;flex-direction:column;gap:8px;margin-top:6px;">
                        <label style="display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--a-border);border-radius:10px;cursor:pointer;">
                            <input type="radio" name="mode" value="design_only">
                            <span>
                                <strong>{{ __('🎨 デザイン・構成のみ適用') }}</strong><br>
                                <small style="color:var(--a-muted);">{{ __('既存の記事は一切変更せず、テーマ配色・コーポレート構成・ヒーロー画像のみ反映します。') }}</small>
                            </span>
                        </label>
                        <label style="display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--a-border);border-radius:10px;cursor:pointer;">
                            <input type="radio" name="mode" value="merge" checked>
                            <span>
                                <strong>{{ __('➕ 安全マージ（既存記事を保持して追加）') }}</strong><br>
                                <small style="color:var(--a-muted);">{{ __('デザインを適用しつつ、パック内の記事・予約枠を追加します（重複スラッグは自動リネーム）。') }}</small>
                            </span>
                        </label>
                        <label style="display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid rgba(245,158,11,0.5);border-radius:10px;cursor:pointer;">
                            <input type="radio" name="mode" value="replace_content">
                            <span>
                                <strong>{{ __('🧹 テンプレート丸ごと適用（既存記事を置換）') }}</strong><br>
                                <small style="color:var(--a-muted);">{{ __('新規サイト構築向け。既存の記事・予約枠をパック内容で置き換えます。') }}</small>
                            </span>
                        </label>
                    </div>
                </div>
                <p style="font-size:0.78rem;color:var(--a-muted);margin-top:0;">
                    {{ __('※ 元のテーマは削除されずに履歴へ残るため、Visual Theme Studio からいつでも1クリックで元に戻せます。') }}
                </p>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary">{{ __('🚀 この内容でインポートを実行') }}</button>
                    <button type="submit" formaction="{{ route('admin.packages.cancel') }}" class="btn btn-ghost">{{ __('キャンセル') }}</button>
                </div>
            </form>
        @else
            <form method="POST" action="{{ route('admin.packages.preview') }}" enctype="multipart/form-data">
                @csrf
                <div class="field">
                    <label>{{ __('.yap-pack.zip ファイルを選択（最大 50MB）') }}</label>
                    <input type="file" name="package_zip" accept=".zip" class="input" required>
                </div>
                <button type="submit" class="btn btn-blue">{{ __('🔍 パッケージを検証・プレビューする') }}</button>
            </form>
        @endif
    </div>

</div>

<script>
function toggleCustomBoxes(show) {
    const el = document.getElementById('custom-export-boxes');
    if (el) el.style.display = show ? 'block' : 'none';
}
</script>
@endsection
