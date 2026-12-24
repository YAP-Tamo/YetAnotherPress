@extends('layouts.admin')

@section('title', 'Visual Theme Studio')
@section('heading', __('Visual Theme Studio（CSS・PHP 知識不要のデザインツール）'))

@push('styles')
<style>
    .studio-wrap {
        display: grid;
        grid-template-columns: 390px minmax(0, 1fr);
        gap: 18px;
        align-items: start;
    }
    .studio-controls {
        background: var(--a-panel);
        border: 1px solid var(--a-border);
        border-radius: 12px;
        overflow: hidden;
    }
    .studio-tabs {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        border-bottom: 1px solid var(--a-border);
        background: var(--a-panel-2);
    }
    .studio-tab {
        padding: 10px 2px;
        text-align: center;
        font-size: 0.72rem;
        font-weight: 700;
        color: var(--a-muted);
        cursor: pointer;
        border: none;
        background: transparent;
        border-bottom: 2px solid transparent;
    }
    .studio-tab.active {
        color: var(--a-accent);
        border-bottom-color: var(--a-accent);
        background: var(--a-panel);
    }
    .studio-pane { padding: 16px; display: none; max-height: 70vh; overflow-y: auto; }
    .studio-pane.active { display: block; }
    .color-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .color-item {
        background: var(--a-bg);
        border: 1px solid var(--a-border);
        border-radius: 8px;
        padding: 8px 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 0.8rem;
    }
    .color-item input[type="color"] {
        width: 34px;
        height: 26px;
        border: none;
        background: none;
        cursor: pointer;
    }
    .preset-btn {
        width: 100%;
        text-align: left;
        padding: 9px 12px;
        border-radius: 8px;
        border: 1px solid var(--a-border);
        background: var(--a-bg);
        color: var(--a-text);
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 8px;
    }
    .preset-btn:hover { border-color: var(--a-accent); }
    .swatches { display: flex; gap: 4px; }
    .swatch { width: 14px; height: 14px; border-radius: 999px; border: 1px solid rgba(255,255,255,0.25); }
    .preview-shell {
        background: var(--a-panel);
        border: 1px solid var(--a-border);
        border-radius: 12px;
        overflow: hidden;
    }
    .preview-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 14px;
        background: var(--a-panel-2);
        border-bottom: 1px solid var(--a-border);
        gap: 10px;
        flex-wrap: wrap;
    }
    .preview-stage {
        background: #06090c;
        display: flex;
        justify-content: center;
        padding: 12px;
    }
    #studio_iframe {
        width: 100%;
        height: 74vh;
        border: 1px solid var(--a-border);
        border-radius: 8px;
        background: #fff;
        transition: width 0.2s ease;
    }
    .widget-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 8px 10px;
        background: var(--a-bg);
        border: 1px solid var(--a-border);
        border-radius: 8px;
        margin-bottom: 6px;
        font-size: 0.84rem;
    }
    @media (max-width: 1100px) {
        .studio-wrap { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<div id="favicon-box" class="card" style="margin-bottom:18px;border-color:rgba(46,229,168,0.4);">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:10px;">
        <div style="display:flex;align-items:center;gap:10px;">
            <img src="{{ $currentFavicon ?? \App\Models\SiteSetting::faviconUrl() }}" alt="Favicon" style="width:32px;height:32px;border-radius:8px;border:1px solid var(--a-border);background:#fff;">
            <div>
                <h2 style="margin:0;font-size:1rem;">🔖 {{ __('サイトアイコン（FAVICON）設定') }}</h2>
                <div style="font-size:0.78rem;color:var(--a-muted);">{{ __('公開サイトと管理画面の両方のブラウザタブアイコンを一括変更できます。複数サイト運営時の見分けに便利です。') }}</div>
            </div>
        </div>
        <form action="{{ route('admin.studio.favicon') }}" method="post" style="margin:0;">
            @csrf
            <input type="hidden" name="reset_favicon" value="1">
            <button type="submit" class="btn btn-ghost btn-sm">{{ __('デフォルトに戻す') }}</button>
        </form>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
        @foreach(($faviconPresets ?? \App\Models\SiteSetting::faviconPresets()) as $pk => $pm)
            <form action="{{ route('admin.studio.favicon') }}" method="post" style="margin:0;">
                @csrf
                <input type="hidden" name="favicon_preset" value="{{ $pk }}">
                <button type="submit" class="btn btn-ghost btn-sm" style="display:inline-flex;align-items:center;gap:6px;">
                    <img src="{{ $pm['url'] }}" alt="" style="width:16px;height:16px;border-radius:3px;">
                    <span>{{ $pm['label'] }}</span>
                </button>
            </form>
        @endforeach
    </div>

    <form action="{{ route('admin.studio.favicon') }}" method="post" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;align-items:end;">
        @csrf
        <div class="field" style="margin:0;">
            <label style="font-size:0.78rem;">{{ __('画像ファイルをアップロード (SVG / PNG / ICO・512KB以下)') }}</label>
            <input type="file" name="favicon_file" accept=".svg,.png,.ico,.jpg,.jpeg,.webp" class="input" style="padding:6px;">
        </div>
        <div class="field" style="margin:0;">
            <label style="font-size:0.78rem;">{{ __('または URL を直接指定') }}</label>
            <input type="text" name="site_favicon_url" class="input" value="{{ str_starts_with($customFaviconRaw ?? '', 'data:') ? '' : ($customFaviconRaw ?? '') }}" placeholder="/storage/uploads/favicon.png">
        </div>
        <div>
            <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">{{ __('ファビコンを保存') }}</button>
        </div>
    </form>
</div>

<div class="studio-wrap">
    <div class="studio-controls">
        <div class="studio-tabs">
            <button type="button" class="studio-tab active" onclick="openTab(0,this)">{{ __('配色') }}</button>
            <button type="button" class="studio-tab" onclick="openTab(1,this)">{{ __('文字') }}</button>
            <button type="button" class="studio-tab" onclick="openTab(2,this)">{{ __('配置') }}</button>
            <button type="button" class="studio-tab" onclick="openTab(3,this)">{{ __('構成') }}</button>
            <button type="button" class="studio-tab" onclick="openTab(6,this)">{{ __('プロフィール') }}</button>
            <button type="button" class="studio-tab" onclick="openTab(4,this)">{{ __('履歴') }}</button>
            <button type="button" class="studio-tab" onclick="openTab(5,this)" style="color:#38bdf8;">✨ AI</button>
        </div>

        {{-- TAB 0: Colors & Presets --}}
        <div class="studio-pane active" id="pane-0">
            <div class="field">
                <label>{{ __('ワンクリック配色プリセット') }}</label>
                @foreach($presets as $key => $p)
                    <button type="button" class="preset-btn" onclick="applyPreset('{{ $key }}')">
                        <span>{{ __($p['label']) }}</span>
                        <span class="swatches">
                            <span class="swatch" style="background:{{ $p['colors']['bg'] }}"></span>
                            <span class="swatch" style="background:{{ $p['colors']['surface'] }}"></span>
                            <span class="swatch" style="background:{{ $p['colors']['primary'] }}"></span>
                            <span class="swatch" style="background:{{ $p['colors']['secondary'] }}"></span>
                        </span>
                    </button>
                @endforeach
            </div>

            <div class="field">
                <label>{{ __('詳細カラーピッカー') }}</label>
                <div class="color-grid">
                    @php
                        $colorLabels = [
                            'bg' => __('ページ背景'), 'surface' => __('カード背景'),
                            'surface_alt' => __('補助背景'), 'border' => __('枠線'),
                            'text' => __('本文文字'), 'muted' => __('補助文字'),
                            'primary' => __('メイン強調'), 'secondary' => __('サブ強調'),
                            'header_bg' => __('ヘッダー背景'), 'footer_bg' => __('フッター背景'),
                        ];
                    @endphp
                    @foreach($colorLabels as $ck => $clabel)
                        <div class="color-item">
                            <span>{{ $clabel }}</span>
                            <input type="color" data-path="colors.{{ $ck }}" value="{{ $activeConfig['colors'][$ck] ?? '#000000' }}">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- TAB 1: Typography --}}
        <div class="studio-pane" id="pane-1">
            <div class="field">
                <label>{{ __('見出しフォント') }}</label>
                <select data-path="typography.heading_font">
                    @foreach($fonts as $fk => $fl)
                        <option value="{{ $fk }}" @selected(($activeConfig['typography']['heading_font'] ?? '') === $fk)>{{ $fl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>{{ __('本文フォント') }}</label>
                <select data-path="typography.body_font">
                    @foreach($fonts as $fk => $fl)
                        <option value="{{ $fk }}" @selected(($activeConfig['typography']['body_font'] ?? '') === $fk)>{{ $fl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>{{ __('基本文字サイズ:') }} <span id="val-base-size">{{ $activeConfig['typography']['base_size'] ?? 16 }}</span>px</label>
                <input type="range" min="13" max="20" step="1" data-path="typography.base_size" data-out="val-base-size" value="{{ $activeConfig['typography']['base_size'] ?? 16 }}" style="width:100%;">
            </div>
            <div class="field">
                <label>{{ __('行間 (line-height):') }} <span id="val-lh">{{ $activeConfig['typography']['line_height'] ?? 1.8 }}</span></label>
                <input type="range" min="1.4" max="2.1" step="0.05" data-path="typography.line_height" data-out="val-lh" value="{{ $activeConfig['typography']['line_height'] ?? 1.8 }}" style="width:100%;">
            </div>
            <div class="field">
                <label>{{ __('見出しサイズ倍率:') }} <span id="val-hscale">{{ $activeConfig['typography']['heading_scale'] ?? 1.15 }}</span></label>
                <input type="range" min="0.95" max="1.4" step="0.05" data-path="typography.heading_scale" data-out="val-hscale" value="{{ $activeConfig['typography']['heading_scale'] ?? 1.15 }}" style="width:100%;">
            </div>
        </div>

        {{-- TAB 2: Layout --}}
        <div class="studio-pane" id="pane-2">
            <div class="field">
                <label>{{ __('ヘッダースタイル') }}</label>
                <select data-path="layout.header_style">
                    <option value="split" @selected(($activeConfig['layout']['header_style'] ?? '') === 'split')>{{ __('左右分割（ロゴ左・メニュー右）') }}</option>
                    <option value="centered" @selected(($activeConfig['layout']['header_style'] ?? '') === 'centered')>{{ __('中央揃え（雑誌風）') }}</option>
                    <option value="left" @selected(($activeConfig['layout']['header_style'] ?? '') === 'left')>{{ __('左寄せコンパクト') }}</option>
                </select>
            </div>
            <div class="field">
                <label>{{ __('記事一覧レイアウト') }}</label>
                <select data-path="layout.post_layout">
                    <option value="grid-2" @selected(($activeConfig['layout']['post_layout'] ?? '') === 'grid-2')>{{ __('2カラム カードグリッド') }}</option>
                    <option value="grid-3" @selected(($activeConfig['layout']['post_layout'] ?? '') === 'grid-3')>{{ __('3カラム カードグリッド') }}</option>
                    <option value="horizontal" @selected(($activeConfig['layout']['post_layout'] ?? '') === 'horizontal')>{{ __('横長リスト（左画像・右テキスト）') }}</option>
                    <option value="magazine" @selected(($activeConfig['layout']['post_layout'] ?? '') === 'magazine')>{{ __('マガジン型（先頭記事ワイド）') }}</option>
                    <option value="classic" @selected(($activeConfig['layout']['post_layout'] ?? '') === 'classic')>{{ __('クラシック1カラム') }}</option>
                </select>
            </div>
            <div class="field">
                <label>{{ __('サムネイル画像の表示方法') }}</label>
                <select data-path="layout.thumb_fit">
                    <option value="cover" @selected(($activeConfig['layout']['thumb_fit'] ?? 'cover') === 'cover')>{{ __('枠いっぱいに切り抜き（写真・風景向け）') }}</option>
                    <option value="contain" @selected(($activeConfig['layout']['thumb_fit'] ?? 'cover') === 'contain')>{{ __('全体を表示・切らない（図解・画面キャプチャ向け）') }}</option>
                </select>
            </div>
            <div class="field">
                <label>{{ __('サイドバー位置') }}</label>
                <select data-path="layout.sidebar_position">
                    <option value="right" @selected(($activeConfig['layout']['sidebar_position'] ?? '') === 'right')>{{ __('右サイドバー') }}</option>
                    <option value="left" @selected(($activeConfig['layout']['sidebar_position'] ?? '') === 'left')>{{ __('左サイドバー') }}</option>
                    <option value="none" @selected(($activeConfig['layout']['sidebar_position'] ?? '') === 'none')>{{ __('サイドバーなし（1カラム集中）') }}</option>
                </select>
            </div>
            <div class="field">
                <label>{{ __('最大コンテンツ幅:') }} <span id="val-mw">{{ $activeConfig['layout']['max_width'] ?? 1120 }}</span>px</label>
                <input type="range" min="860" max="2400" step="20" data-path="layout.max_width" data-out="val-mw" value="{{ $activeConfig['layout']['max_width'] ?? 1120 }}" style="width:100%;">
                <div style="display:flex;flex-wrap:wrap;gap:5px;margin-top:6px;">
                    <button type="button" class="btn btn-ghost btn-sm" style="padding:3px 7px;font-size:0.74rem;" onclick="setMaxWidthPreset(1120, 'fixed')">1120px ({{ __('標準') }})</button>
                    <button type="button" class="btn btn-ghost btn-sm" style="padding:3px 7px;font-size:0.74rem;" onclick="setMaxWidthPreset(1440, 'fixed')">1440px ({{ __('ワイド') }})</button>
                    <button type="button" class="btn btn-ghost btn-sm" style="padding:3px 7px;font-size:0.74rem;" onclick="setMaxWidthPreset(1800, 'fluid')">1800px (4K)</button>
                    <button type="button" class="btn btn-ghost btn-sm" style="padding:3px 7px;font-size:0.74rem;" onclick="setMaxWidthPreset(2200, 'fluid')">2200px ({{ __('4Kワイド') }})</button>
                </div>
            </div>
            <div class="field">
                <label>{{ __('大画面（4K・ワイドモニタ）幅モード') }}</label>
                <select data-path="layout.width_mode">
                    <option value="fixed" @selected(($activeConfig['layout']['width_mode'] ?? 'fixed') === 'fixed')>{{ __('固定最大幅（スライダー値まで）') }}</option>
                    <option value="fluid" @selected(($activeConfig['layout']['width_mode'] ?? 'fixed') === 'fluid')>{{ __('4K・ワイド画面自動拡張（画面幅の94%まで柔軟に拡大）') }}</option>
                </select>
            </div>
            <div class="field">
                <label>{{ __('カード角丸:') }} <span id="val-rad">{{ $activeConfig['layout']['card_radius'] ?? 14 }}</span>px</label>
                <input type="range" min="0" max="28" step="2" data-path="layout.card_radius" data-out="val-rad" value="{{ $activeConfig['layout']['card_radius'] ?? 14 }}" style="width:100%;">
            </div>
            <div class="field">
                <label>{{ __('カードの影') }}</label>
                <select data-path="layout.card_shadow">
                    <option value="none" @selected(($activeConfig['layout']['card_shadow'] ?? '') === 'none')>{{ __('なし（フラット）') }}</option>
                    <option value="soft" @selected(($activeConfig['layout']['card_shadow'] ?? '') === 'soft')>{{ __('ソフト') }}</option>
                    <option value="elevated" @selected(($activeConfig['layout']['card_shadow'] ?? '') === 'elevated')>{{ __('立体（強め）') }}</option>
                </select>
            </div>
            <div class="field">
                <label>{{ __('カード内余白:') }} <span id="val-pad">{{ $activeConfig['layout']['content_padding'] ?? 26 }}</span>px</label>
                <input type="range" min="16" max="40" step="2" data-path="layout.content_padding" data-out="val-pad" value="{{ $activeConfig['layout']['content_padding'] ?? 26 }}" style="width:100%;">
            </div>
        </div>

        {{-- TAB 3: Hero, Sections & Sidebar Widgets --}}
        <div class="studio-pane" id="pane-3">
            <div class="field">
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);">
                    <input type="checkbox" data-path="hero.enabled" @checked($activeConfig['hero']['enabled'] ?? true)> {{ __('ヒーローバナーを表示') }}
                </label>
            </div>
            <div class="field"><label>{{ __('ヒーローバッジ') }}</label><input type="text" class="input" data-path="hero.badge" value="{{ $activeConfig['hero']['badge'] ?? '' }}"></div>
            <div class="field"><label>{{ __('ヒーロー見出し') }}</label><input type="text" class="input" data-path="hero.title" value="{{ $activeConfig['hero']['title'] ?? '' }}"></div>
            <div class="field"><label>{{ __('ヒーロー説明文') }}</label><textarea rows="2" data-path="hero.subtitle">{{ $activeConfig['hero']['subtitle'] ?? '' }}</textarea></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div class="field"><label>{{ __('ヒーローCTAボタン文言') }}</label><input type="text" class="input" data-path="hero.cta_label" value="{{ $activeConfig['hero']['cta_label'] ?? '' }}" placeholder="{{ __('記事一覧を見る') }}"></div>
                <div class="field"><label>{{ __('ヒーローCTAリンク先') }}</label><input type="text" class="input" data-path="hero.cta_url" value="{{ $activeConfig['hero']['cta_url'] ?? '#articles' }}" placeholder="#articles"></div>
            </div>
            <div class="field">
                <label>{{ __('ヒーロースタイル') }}</label>
                <select data-path="hero.style">
                    <option value="gradient" @selected(($activeConfig['hero']['style'] ?? '') === 'gradient')>{{ __('グラデーション') }}</option>
                    <option value="bordered" @selected(($activeConfig['hero']['style'] ?? '') === 'bordered')>{{ __('カード枠付き') }}</option>
                    <option value="minimal" @selected(($activeConfig['hero']['style'] ?? '') === 'minimal')>{{ __('ミニマル') }}</option>
                </select>
            </div>

            <div class="field" style="display:grid;gap:6px;padding-top:8px;border-top:1px solid var(--a-border);">
                <label>{{ __('表示パーツ') }}</label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;"><input type="checkbox" data-path="sections.show_category_bar" @checked($activeConfig['sections']['show_category_bar'] ?? true)> {{ __('上部カテゴリーバー') }}</label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;"><input type="checkbox" data-path="sections.show_excerpt" @checked($activeConfig['sections']['show_excerpt'] ?? true)> {{ __('記事カードの抜粋文') }}</label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;"><input type="checkbox" data-path="sections.show_author" @checked($activeConfig['sections']['show_author'] ?? true)> {{ __('著者名') }}</label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;"><input type="checkbox" data-path="sections.show_reading_time" @checked($activeConfig['sections']['show_reading_time'] ?? true)> {{ __('読了目安時間') }}</label>
                <div style="font-size:0.76rem;color:var(--a-muted);margin-top:4px;">
                    🌐 {{ __('言語セレクタの表示・非表示や対象言語の絞り込みは') }} <a href="{{ route('admin.ai.index') }}#public-lang-switcher">{{ __('AI・多言語設定へ ↗') }}</a>
                </div>
            </div>

            <div class="field" style="padding-top:8px;border-top:1px solid var(--a-border);">
                <label>{{ __('サイドバーウィジェット（表示切替・並び替え）') }}</label>
                <div id="widget-list"></div>
            </div>

            <div class="field">
                <label>{{ __('フッター表記') }}</label>
                <input type="text" class="input" data-path="footer_text" value="{{ $activeConfig['footer_text'] ?? '' }}">
            </div>
        </div>

        {{-- TAB 6: Profile, Logo & Header Banner --}}
        @php
            $pf = $activeConfig['profile'] ?? [];
            $pfTagsStr = is_array($pf['tags'] ?? null) ? implode(', ', $pf['tags']) : '';
        @endphp
        <div class="studio-pane" id="pane-6">
            <div style="font-size:0.86rem;font-weight:700;margin-bottom:10px;color:var(--a-text);">👤 {{ __('サイドバー・プロフィール設定') }}</div>

            <div class="field">
                <label>{{ __('プロフィールアイコン画像') }}</label>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                    <img id="preview-profile-avatar" src="{{ !empty($pf['avatar_url']) ? $pf['avatar_url'] : ($activeConfig['logo_url'] ?? '') }}" alt="" style="width:48px;height:48px;border-radius:999px;object-fit:cover;border:1px solid var(--a-border);background:var(--a-bg);{{ empty($pf['avatar_url']) && empty($activeConfig['logo_url']) ? 'display:none;' : '' }}">
                    <div style="display:flex;gap:6px;flex-wrap:wrap;flex:1;">
                        <label class="btn btn-primary btn-sm" style="cursor:pointer;margin:0;">
                            {{ __('画像をアップロード') }}
                            <input type="file" accept=".png,.jpg,.jpeg,.webp,.gif,.svg" style="display:none;" onchange="uploadStudioAsset(this, 'avatar', 'profile.avatar_url', 'preview-profile-avatar')">
                        </label>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="clearStudioAsset('profile.avatar_url', 'preview-profile-avatar')">{{ __('クリア') }}</button>
                    </div>
                </div>
                <input type="text" class="input" style="font-size:0.8rem;" data-path="profile.avatar_url" value="{{ $pf['avatar_url'] ?? '' }}" placeholder="/storage/uploads/studio/avatar.png">
                <div id="upload-status-avatar" style="font-size:0.74rem;color:var(--a-muted);margin-top:4px;"></div>
            </div>

            <div class="field">
                <label>{{ __('表示名・ハンドルネーム') }}</label>
                <input type="text" class="input" data-path="profile.name" value="{{ $pf['name'] ?? '' }}" placeholder="{{ __('例: サイト運営者名') }}">
            </div>

            <div class="field">
                <label>{{ __('肩書き・サブタイトル') }}</label>
                <input type="text" class="input" data-path="profile.role" value="{{ $pf['role'] ?? '' }}" placeholder="{{ __('例: エンジニア / ブロガー') }}">
            </div>

            <div class="field">
                <label>{{ __('自己紹介文') }}</label>
                <textarea rows="3" data-path="profile.bio" placeholder="{{ __('サイドバーに表示される自己紹介文を入力してください') }}">{{ $pf['bio'] ?? '' }}</textarea>
            </div>

            <div class="field">
                <label>{{ __('プロフィールタグ（カンマ区切り・最大12個）') }}</label>
                <input type="text" id="profile-tags-input" class="input" value="{{ $pfTagsStr }}" placeholder="{{ __('例: Laravel, AI, 写真, ガジェット') }}" oninput="updateProfileTags(this.value)">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <div class="field">
                    <label>{{ __('詳細ボタン文言') }}</label>
                    <input type="text" class="input" data-path="profile.link_label" value="{{ $pf['link_label'] ?? '' }}" placeholder="{{ __('詳しく見る →') }}">
                </div>
                <div class="field">
                    <label>{{ __('詳細リンク先URL') }}</label>
                    <input type="text" class="input" data-path="profile.link_url" value="{{ $pf['link_url'] ?? '/page/about' }}" placeholder="/page/about">
                </div>
            </div>

            <div class="field">
                <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                    <input type="checkbox" data-path="profile.show_message_btn" @checked($pf['show_message_btn'] ?? true)>
                    {{ __('「メッセージを送る」ボタンを表示') }}
                </label>
            </div>

            <div style="padding-top:12px;margin-top:12px;border-top:1px solid var(--a-border);">
                <div style="font-size:0.86rem;font-weight:700;margin-bottom:10px;color:var(--a-text);">🖼️ {{ __('サイトロゴ・ヘッダーバナー画像') }}</div>

                <div class="field">
                    <label>{{ __('サイトロゴ画像（バナー未設定時に表示）') }}</label>
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                        <img id="preview-site-logo" src="{{ $activeConfig['logo_url'] ?? '' }}" alt="" style="height:34px;max-width:120px;object-fit:contain;border:1px solid var(--a-border);border-radius:6px;background:var(--a-bg);{{ empty($activeConfig['logo_url']) ? 'display:none;' : '' }}">
                        <label class="btn btn-ghost btn-sm" style="cursor:pointer;margin:0;">
                            {{ __('ロゴをアップロード') }}
                            <input type="file" accept=".png,.jpg,.jpeg,.webp,.gif,.svg" style="display:none;" onchange="uploadStudioAsset(this, 'logo', 'logo_url', 'preview-site-logo')">
                        </label>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="clearStudioAsset('logo_url', 'preview-site-logo')">{{ __('クリア') }}</button>
                    </div>
                    <input type="text" class="input" style="font-size:0.8rem;" data-path="logo_url" value="{{ $activeConfig['logo_url'] ?? '' }}" placeholder="/storage/uploads/studio/logo.png">
                    <div id="upload-status-logo" style="font-size:0.74rem;color:var(--a-muted);margin-top:4px;"></div>
                </div>

                <div class="field">
                    <label>{{ __('ヘッダーバナー画像') }}</label>
                    <div style="margin-bottom:6px;">
                        <img id="preview-header-banner" src="{{ $activeConfig['header_banner_url'] ?? '' }}" alt="" style="width:100%;max-height:90px;object-fit:cover;border:1px solid var(--a-border);border-radius:6px;background:var(--a-bg);margin-bottom:6px;{{ empty($activeConfig['header_banner_url']) ? 'display:none;' : '' }}">
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <label class="btn btn-ghost btn-sm" style="cursor:pointer;margin:0;">
                                {{ __('バナーをアップロード') }}
                                <input type="file" accept=".png,.jpg,.jpeg,.webp,.gif,.svg" style="display:none;" onchange="uploadStudioAsset(this, 'banner', 'header_banner_url', 'preview-header-banner')">
                            </label>
                            <button type="button" class="btn btn-ghost btn-sm" onclick="clearStudioAsset('header_banner_url', 'preview-header-banner')">{{ __('クリア') }}</button>
                        </div>
                    </div>
                    <input type="text" class="input" style="font-size:0.8rem;" data-path="header_banner_url" value="{{ $activeConfig['header_banner_url'] ?? '' }}" placeholder="/storage/uploads/studio/banner.jpg">
                    <div id="upload-status-banner" style="font-size:0.74rem;color:var(--a-muted);margin-top:4px;"></div>
                </div>

                <div style="font-size:0.76rem;color:var(--a-muted);padding:8px 10px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);">
                    ℹ️ {{ __('サイトタイトルとキャッチコピーは') }} <a href="{{ route('admin.security.index') }}">{{ __('セキュリティ・基本設定') }}</a> {{ __('で変更できます。') }}
                </div>
            </div>
        </div>

        {{-- TAB 4: Menu & Revision History --}}
        <div class="studio-pane" id="pane-4">
            <div class="field">
                <label>{{ __('ヘッダーナビゲーションメニュー') }}</label>
                <div id="menu-list"></div>
                <button type="button" class="btn btn-ghost btn-sm" onclick="addMenuItem()" style="margin-top:6px;">{{ __('+ メニュー項目を追加') }}</button>
            </div>

            <div class="field" style="padding-top:12px;border-top:1px solid var(--a-border);">
                <label>{{ __('デザイン履歴（ワンクリックでロールバック）') }}</label>
                @foreach($history as $h)
                    <div class="widget-row">
                        <div>
                            <strong>{{ $h->name }}</strong>
                            @if($h->is_active)<span class="badge badge-ok">{{ __('公開中') }}</span>@endif
                            <div style="font-size:0.72rem;color:var(--a-muted);">{{ $h->created_at->format('Y-m-d H:i') }}</div>
                        </div>
                        @if(!$h->is_active)
                            <form action="{{ route('admin.studio.rollback', $h) }}" method="post" onsubmit="return confirm({{ json_encode(__('このデザインへ戻しますか？')) }});">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm">{{ __('復元') }}</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- TAB 5: AI Design Assistant & Nano Banana Banner --}}
        <div class="studio-pane" id="pane-5">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;gap:6px;flex-wrap:wrap;">
                <strong style="font-size:0.9rem;">{{ __('✨ Gemini テーマデザイナー') }}</strong>
                @if(!empty($aiSummary['has_api_key']))
                    <span class="badge badge-ok">{{ $aiSummary['text_model'] }}</span>
                @else
                    <span class="badge badge-warn">{{ __('API 未設定') }}</span>
                @endif
            </div>

            @if(empty($aiSummary['has_api_key']))
                <div style="font-size:0.8rem;color:var(--a-muted);padding:10px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);margin-bottom:14px;">
                    {{ __('Gemini API キーを設定すると、自然言語でのテーマ調整や Nano Banana バナー生成がここから直接使えます。') }}
                    <a href="{{ route('admin.ai.index') }}">{{ __('AI 設定へ →') }}</a>
                </div>
            @endif

            <div class="field">
                <label>{{ __('デザインの要望を入力（配色・フォント・雰囲気）') }}</label>
                <textarea id="studio-ai-instruction" rows="3" placeholder="{{ __('例: 清潔感のあるエメラルドグリーンを基調に、温かみのあるオレンジアクセントのデザインにして') }}"></textarea>
                <div style="display:flex;gap:4px;flex-wrap:wrap;margin-top:6px;">
                    <button type="button" class="btn btn-ghost btn-sm" style="font-size:0.72rem;padding:3px 7px;" onclick="setStudioPrompt('爽やかなエメラルドグリーンを基調に、春の桜ピンクを少しアクセントにした清潔感のあるサイト')">{{ __('春の爽やか系') }}</button>
                    <button type="button" class="btn btn-ghost btn-sm" style="font-size:0.72rem;padding:3px 7px;" onclick="setStudioPrompt('明るくモダンで読みやすい、見出し大きめのエディトリアル・マガジン風レイアウト')">{{ __('マガジン風') }}</button>
                    <button type="button" class="btn btn-ghost btn-sm" style="font-size:0.72rem;padding:3px 7px;" onclick="setStudioPrompt('シャープな等幅見出しと清潔な白カード、ミントグリーンのモダン技術ブログ風')">{{ __('技術ブログ風') }}</button>
                </div>
            </div>

            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px;">
                <button type="button" id="studio-ai-run-btn" class="btn btn-blue btn-sm" onclick="runStudioAiSuggest()" @disabled(empty($aiSummary['has_api_key']))>{{ __('✨ Gemini に提案させる') }}</button>
                <button type="button" id="studio-ai-undo-btn" class="btn btn-warn btn-sm" style="display:none;" onclick="undoStudioAi()">{{ __('↩️ AI変更前に戻す') }}</button>
            </div>
            <div id="studio-ai-status" style="display:none;font-size:0.78rem;padding:8px 10px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-blue);margin-bottom:14px;line-height:1.5;"></div>

            <div style="padding-top:12px;border-top:1px solid var(--a-border);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                    <strong style="font-size:0.88rem;">{{ __('🍌 Nano Banana ヘッダーバナー生成') }}</strong>
                    <span style="font-size:0.72rem;color:var(--a-muted);">~{{ \App\Services\GeminiService::formatCost((float) ($aiSummary['image_pricing']['image_usd'] ?? 0.039), $aiSummary['currency'] ?? null) }}/{{ __('枚') }}</span>
                </div>
                <div class="field">
                    <label>{{ __('現在のヘッダーバナー URL（直接指定も可）') }}</label>
                    <input type="text" id="studio-banner-url" class="input" style="font-size:0.8rem;" data-path="header_banner_url" value="{{ $activeConfig['header_banner_url'] ?? '' }}" placeholder="/images/header-banner.jpg">
                </div>
                <div class="field">
                    <label>{{ __('新しいバナーのイメージ（プロンプト）') }}</label>
                    <textarea id="studio-nb-prompt" rows="2" placeholder="{{ __('例: テック系ブログの横長ヘッダーバナー、清潔感のあるミントグリーン背景、モダンな幾何学デザイン') }}"></textarea>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
                    <select id="studio-nb-style" style="width:auto;flex:1;padding:5px 8px;font-size:0.78rem;">
                        <option value="retro-illustration">{{ __('エディトリアルイラスト') }}</option>
                        <option value="pixel-art">{{ __('ピクセルアート') }}</option>
                        <option value="diagram">{{ __('フラットデザイン') }}</option>
                    </select>
                    <button type="button" id="studio-nb-btn" class="btn btn-warn btn-sm" onclick="runStudioNanoBanana()" @disabled(empty($aiSummary['has_api_key']))>{{ __('🍌 バナー生成') }}</button>
                </div>
                <div id="studio-nb-status" style="display:none;font-size:0.78rem;padding:8px 10px;border-radius:8px;background:var(--a-bg);border:1px solid #f59e0b;margin-bottom:8px;"></div>
                <div id="studio-nb-preview-box" style="display:none;">
                    <img id="studio-nb-img" src="" alt="Generated banner" style="width:100%;border-radius:8px;border:1px solid var(--a-border);margin-bottom:6px;">
                    <div style="display:flex;gap:6px;">
                        <button type="button" class="btn btn-primary btn-sm" onclick="applyStudioBanner()">{{ __('🖼️ バナーに適用') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="restoreOriginalBanner()">{{ __('元のバナーに戻す') }}</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Publish Bar --}}
        <form action="{{ route('admin.studio.publish') }}" method="post" id="publish-form" style="padding:14px 16px;border-top:1px solid var(--a-border);background:var(--a-panel-2);display:grid;gap:8px;">
            @csrf
            <input type="hidden" name="config_json" id="config_json_input">
            <input type="text" id="theme_name_input" name="theme_name" class="input" placeholder="{{ __('バージョン名（例: 春のフレッシュテーマ）') }}" style="font-size:0.84rem;padding:7px 10px;">
            <button type="submit" class="btn btn-primary" style="width:100%;">{{ __('このデザインをサイトに公開する') }}</button>
        </form>
    </div>

    {{-- Live Preview --}}
    <div class="preview-shell">
        <div class="preview-toolbar">
            <div style="font-size:0.84rem;font-weight:700;color:var(--a-accent);">{{ __('ライブプレビュー') }} <span id="sync-status" style="color:var(--a-muted);font-weight:400;margin-left:8px;">{{ __('同期済み') }}</span></div>
            <div style="display:flex;gap:6px;">
                <button type="button" class="btn btn-ghost btn-sm" onclick="setViewport('100%')">PC</button>
                <button type="button" class="btn btn-ghost btn-sm" onclick="setViewport('768px')">{{ __('タブレット') }}</button>
                <button type="button" class="btn btn-ghost btn-sm" onclick="setViewport('390px')">{{ __('スマホ') }}</button>
                <button type="button" class="btn btn-blue btn-sm" onclick="pushPreview()">{{ __('再読込') }}</button>
            </div>
        </div>
        <div class="preview-stage">
            <iframe id="studio_iframe" src="{{ route('blog.index', ['studio_preview' => 1]) }}"></iframe>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const PRESETS = @json($presets);
let themeConfig = @json($activeConfig);
let debounceTimer = null;

function openTab(idx, btn) {
    document.querySelectorAll('.studio-tab').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.studio-pane').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('pane-' + idx).classList.add('active');
}

function setViewport(w) {
    document.getElementById('studio_iframe').style.width = w;
}

function setByPath(obj, path, val) {
    const parts = path.split('.');
    let cur = obj;
    for (let i = 0; i < parts.length - 1; i++) {
        if (!cur[parts[i]] || typeof cur[parts[i]] !== 'object') cur[parts[i]] = {};
        cur = cur[parts[i]];
    }
    cur[parts[parts.length - 1]] = val;
}

function applyPreset(key) {
    if (!PRESETS[key]) return;
    themeConfig.preset = key;
    themeConfig.colors = Object.assign({}, PRESETS[key].colors);
    document.querySelectorAll('input[type="color"][data-path^="colors."]').forEach(el => {
        const k = el.dataset.path.split('.')[1];
        if (themeConfig.colors[k]) el.value = themeConfig.colors[k];
    });
    schedulePreview();
}

function renderWidgets() {
    const box = document.getElementById('widget-list');
    box.innerHTML = '';
    (themeConfig.sidebar_widgets || []).forEach((w, idx) => {
        const row = document.createElement('div');
        row.className = 'widget-row';
        row.innerHTML = `
            <label style="display:flex;align-items:center;gap:6px;margin:0;color:var(--a-text);flex:1;min-width:0;">
                <input type="checkbox" ${w.enabled ? 'checked' : ''} onchange="toggleWidget(${idx}, this.checked)">
                <input type="text" class="input" style="padding:4px 7px;font-size:0.8rem;flex:1;min-width:0;" value="${String(w.label || '').replace(/"/g,'&quot;')}" oninput="renameWidget(${idx}, this.value)">
            </label>
            <div style="display:flex;gap:4px;">
                <button type="button" class="btn btn-ghost btn-sm" onclick="moveWidget(${idx},-1)">↑</button>
                <button type="button" class="btn btn-ghost btn-sm" onclick="moveWidget(${idx},1)">↓</button>
            </div>
        `;
        box.appendChild(row);
    });
}
function toggleWidget(idx, checked) {
    themeConfig.sidebar_widgets[idx].enabled = checked;
    schedulePreview();
}
function renameWidget(idx, val) {
    themeConfig.sidebar_widgets[idx].label = val;
    schedulePreview();
}
function moveWidget(idx, delta) {
    const arr = themeConfig.sidebar_widgets;
    const ni = idx + delta;
    if (ni < 0 || ni >= arr.length) return;
    [arr[idx], arr[ni]] = [arr[ni], arr[idx]];
    renderWidgets();
    schedulePreview();
}

function renderMenu() {
    const box = document.getElementById('menu-list');
    box.innerHTML = '';
    (themeConfig.menu || []).forEach((m, idx) => {
        const row = document.createElement('div');
        row.style.cssText = 'display:grid;grid-template-columns:1fr 1fr auto;gap:6px;margin-bottom:6px;';
        row.innerHTML = `
            <input type="text" class="input" style="padding:6px 8px;font-size:0.82rem;" value="${m.label.replace(/"/g,'&quot;')}" oninput="themeConfig.menu[${idx}].label=this.value;schedulePreview();">
            <input type="text" class="input" style="padding:6px 8px;font-size:0.82rem;" value="${m.url.replace(/"/g,'&quot;')}" oninput="themeConfig.menu[${idx}].url=this.value;schedulePreview();">
            <button type="button" class="btn btn-danger btn-sm" onclick="themeConfig.menu.splice(${idx},1);renderMenu();schedulePreview();">×</button>
        `;
        box.appendChild(row);
    });
}
function addMenuItem() {
    themeConfig.menu = themeConfig.menu || [];
    themeConfig.menu.push({ label: @json(__('新規リンク')), url: '/' });
    renderMenu();
    schedulePreview();
}

function schedulePreview() {
    document.getElementById('sync-status').textContent = @json(__('更新中...'));
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(pushPreview, 260);
}

async function pushPreview() {
    document.getElementById('config_json_input').value = JSON.stringify(themeConfig);
    try {
        await fetch('{{ route("admin.studio.preview") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ config: themeConfig })
        });
        const iframe = document.getElementById('studio_iframe');
        iframe.src = '{{ route("blog.index", ["studio_preview" => 1]) }}&_t=' + Date.now();
        document.getElementById('sync-status').textContent = @json(__('同期済み'));
    } catch (e) {
        document.getElementById('sync-status').textContent = @json(__('同期エラー'));
    }
}

document.querySelectorAll('[data-path]').forEach(el => {
    const ev = (el.tagName === 'SELECT' || el.type === 'checkbox') ? 'change' : 'input';
    el.addEventListener(ev, () => {
        let val = el.type === 'checkbox' ? el.checked : el.value;
        if (el.type === 'range') {
            val = el.step && el.step.includes('.') ? parseFloat(val) : parseInt(val, 10);
            if (el.dataset.out) document.getElementById(el.dataset.out).textContent = val;
        }
        setByPath(themeConfig, el.dataset.path, val);
        schedulePreview();
    });
});

document.getElementById('publish-form').addEventListener('submit', () => {
    document.getElementById('config_json_input').value = JSON.stringify(themeConfig);
});

renderWidgets();
renderMenu();
document.getElementById('config_json_input').value = JSON.stringify(themeConfig);

// ===== Phase 4: Studio AI Designer & Nano Banana Banner =====
const STUDIO_AI_SUGGEST_URL = '{{ route("admin.studio.ai_suggest") }}';
const STUDIO_NB_URL = '{{ route("admin.ai.generate_image") }}';
const STUDIO_CSRF = document.querySelector('meta[name="csrf-token"]').content;
let studioPrevConfig = null;
const studioOriginalBanner = themeConfig.header_banner_url || '';
let studioLastBannerUrl = '';

function setStudioPrompt(text) {
    document.getElementById('studio-ai-instruction').value = text;
}

function setMaxWidthPreset(px, mode) {
    themeConfig.layout = themeConfig.layout || {};
    themeConfig.layout.max_width = px;
    themeConfig.layout.width_mode = mode || 'fixed';
    syncControlsFromConfig();
    schedulePreview();
}

const STUDIO_UPLOAD_ASSET_URL = '{{ route("admin.studio.upload_asset") }}';

function updateProfileTags(raw) {
    themeConfig.profile = themeConfig.profile || {};
    themeConfig.profile.tags = String(raw || '')
        .split(/[,、]+/)
        .map(s => s.trim())
        .filter(Boolean)
        .slice(0, 12);
    schedulePreview();
}

function clearStudioAsset(path, previewImgId) {
    setByPath(themeConfig, path, '');
    document.querySelectorAll('[data-path="' + path + '"]').forEach(el => { el.value = ''; });
    const img = document.getElementById(previewImgId);
    if (img) { img.src = ''; img.style.display = 'none'; }
    schedulePreview();
}

async function uploadStudioAsset(inputEl, kind, path, previewImgId) {
    const file = inputEl.files && inputEl.files[0];
    if (!file) return;
    const statusEl = document.getElementById('upload-status-' + kind);
    if (statusEl) statusEl.textContent = @json(__('アップロード中...'));
    const fd = new FormData();
    fd.append('file', file);
    fd.append('kind', kind);
    try {
        const res = await fetch(STUDIO_UPLOAD_ASSET_URL, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': STUDIO_CSRF,
                'Accept': 'application/json'
            },
            body: fd
        });
        const data = await res.json();
        if (!res.ok || !data.ok || !data.url) {
            throw new Error(data.message || 'Upload failed');
        }
        setByPath(themeConfig, path, data.url);
        document.querySelectorAll('[data-path="' + path + '"]').forEach(el => { el.value = data.url; });
        const img = document.getElementById(previewImgId);
        if (img) { img.src = data.url; img.style.display = 'block'; }
        if (statusEl) statusEl.textContent = @json(__('アップロード完了！公開ボタンを押すと反映されます。'));
        schedulePreview();
    } catch (e) {
        if (statusEl) statusEl.textContent = @json(__('アップロードに失敗しました（4MB以下の画像を選択してください）。'));
    } finally {
        inputEl.value = '';
    }
}

function syncControlsFromConfig() {
    document.querySelectorAll('[data-path]').forEach(el => {
        const parts = el.dataset.path.split('.');
        let val = themeConfig;
        for (const p of parts) {
            if (val && typeof val === 'object' && p in val) val = val[p];
            else { val = undefined; break; }
        }
        if (val === undefined) return;
        if (el.type === 'checkbox') el.checked = Boolean(val);
        else el.value = val;
        if (el.dataset.out) {
            const outEl = document.getElementById(el.dataset.out);
            if (outEl) outEl.textContent = val;
        }
    });
    renderWidgets();
    renderMenu();
}

async function runStudioAiSuggest() {
    const instruction = document.getElementById('studio-ai-instruction').value.trim();
    const st = document.getElementById('studio-ai-status');
    const btn = document.getElementById('studio-ai-run-btn');
    if (instruction.length < 3) {
        st.style.display = 'block';
        st.textContent = @json(__('デザインの要望を入力してください。'));
        return;
    }

    btn.disabled = true;
    st.style.display = 'block';
    st.style.borderColor = '#38bdf8';
    st.textContent = @json(__('⏳ Gemini が配色とレイアウトをデザインしています...'));

    try {
        const res = await fetch(STUDIO_AI_SUGGEST_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': STUDIO_CSRF, 'Accept': 'application/json' },
            body: JSON.stringify({ instruction, config: themeConfig })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            st.style.borderColor = '#ef4444';
            st.textContent = '❌ ' + (data.message || @json(__('テーマ提案に失敗しました')));
            return;
        }

        studioPrevConfig = JSON.parse(JSON.stringify(themeConfig));
        themeConfig = data.config;
        syncControlsFromConfig();
        document.getElementById('studio-ai-undo-btn').style.display = 'inline-flex';
        const nameInput = document.getElementById('theme_name_input');
        if (nameInput && data.theme_name) nameInput.value = data.theme_name;

        const costTxt = data.usage ? `${@json(__('（目安 約'))}${Number(data.usage.jpy).toFixed(2)}${@json(__('円）'))}` : '';
        st.style.borderColor = '#22c55e';
        st.innerHTML = `✅ <strong>${data.theme_name || 'AIデザイン案'}</strong> ${@json(__('をライブプレビューへ適用しました'))} ${costTxt}<br><span style="color:var(--a-muted);">${data.summary || ''}</span>`;
        pushPreview();
    } catch (e) {
        st.style.borderColor = '#ef4444';
        st.textContent = @json(__('❌ 通信エラーが発生しました。'));
    } finally {
        btn.disabled = false;
    }
}

function undoStudioAi() {
    if (!studioPrevConfig) return;
    themeConfig = studioPrevConfig;
    studioPrevConfig = null;
    syncControlsFromConfig();
    document.getElementById('studio-ai-undo-btn').style.display = 'none';
    const st = document.getElementById('studio-ai-status');
    st.style.display = 'block';
    st.textContent = @json(__('↩️ AI 適用前のデザインに戻しました。'));
    pushPreview();
}

async function runStudioNanoBanana() {
    const prompt = document.getElementById('studio-nb-prompt').value.trim();
    const st = document.getElementById('studio-nb-status');
    const btn = document.getElementById('studio-nb-btn');
    if (prompt.length < 3) {
        st.style.display = 'block';
        st.textContent = @json(__('バナーのイメージを入力してください。'));
        return;
    }

    btn.disabled = true;
    st.style.display = 'block';
    st.style.borderColor = '#f59e0b';
    st.textContent = @json(__('⏳ Nano Banana でヘッダーバナーを生成中（15〜30秒）...'));

    try {
        const res = await fetch(STUDIO_NB_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': STUDIO_CSRF, 'Accept': 'application/json' },
            body: JSON.stringify({
                prompt: prompt + ' Wide horizontal website header banner composition.',
                aspect_ratio: '16:9',
                style: document.getElementById('studio-nb-style').value,
                apply_watermark: 0
            })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            st.style.borderColor = '#ef4444';
            st.textContent = '❌ ' + (data.message || @json(__('生成に失敗しました')));
            return;
        }

        studioLastBannerUrl = data.media.url;
        document.getElementById('studio-nb-img').src = studioLastBannerUrl;
        document.getElementById('studio-nb-preview-box').style.display = 'block';
        const costTxt = data.usage ? `${@json(__('（目安 約'))}${Number(data.usage.jpy).toFixed(1)}${@json(__('円）'))}` : '';
        st.style.borderColor = '#22c55e';
        st.textContent = `${@json(__('✅ バナー生成完了！'))}${costTxt} ${@json(__('下の「バナーに適用」でプレビュー確認できます。'))}`;
    } catch (e) {
        st.style.borderColor = '#ef4444';
        st.textContent = @json(__('❌ 通信エラーが発生しました。'));
    } finally {
        btn.disabled = false;
    }
}

function applyStudioBanner() {
    if (!studioLastBannerUrl) return;
    themeConfig.header_banner_url = studioLastBannerUrl;
    const inp = document.getElementById('studio-banner-url');
    if (inp) inp.value = studioLastBannerUrl;
    pushPreview();
}

function restoreOriginalBanner() {
    themeConfig.header_banner_url = studioOriginalBanner;
    const inp = document.getElementById('studio-banner-url');
    if (inp) inp.value = studioOriginalBanner;
    pushPreview();
}
</script>
@endpush
