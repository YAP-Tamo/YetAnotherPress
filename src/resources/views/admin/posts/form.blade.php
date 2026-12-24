@extends('layouts.admin')

@section('title', $post->exists ? __('記事を編集') : __('新規作成'))
@section('heading', $post->exists ? ($post->type === 'page' ? __('固定ページ編集') : __('記事編集')) : ($post->type === 'page' ? __('固定ページ新規作成') : __('記事新規作成')))

@section('content')
<div id="autosave-restore-banner" style="display:none;background:#1e3a2f;border:1px solid #22c55e;color:#dcfce7;padding:12px 16px;border-radius:10px;margin-bottom:16px;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
    <span>{{ __('💾 前回の未保存の下書き（自動保存）が残っています。復元しますか？') }}</span>
    <div style="display:flex;gap:8px;">
        <button type="button" class="btn btn-primary btn-sm" onclick="restoreAutosave()">{{ __('下書きを復元') }}</button>
        <button type="button" class="btn btn-ghost btn-sm" onclick="discardAutosave()">{{ __('破棄') }}</button>
    </div>
</div>

<form id="post-editor-form" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" method="post">
    @csrf
    @if($post->exists) @method('PUT') @endif
    <input type="hidden" name="type" value="{{ old('type', $post->type) }}">

    <div style="display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:20px;align-items:start;">
        <div>
            <div class="card">
                <div class="field">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <label style="margin:0;">{{ __('タイトル *') }}</label>
                        <span id="autosave-status" style="font-size:0.75rem;color:var(--a-muted);">{{ __('自動保存待機中') }}</span>
                    </div>
                    <input type="text" id="post_title" name="title" class="input" required value="{{ old('title', $post->title) }}" placeholder="{{ __('記事タイトルを入力...') }}" style="margin-top:6px;">
                </div>

                <div class="field">
                    <label>{{ __('本文（Markdown 対応・画像') }} <code>Ctrl+V</code> {{ __('貼付 ＆ ドラッグ＆ドロップ対応）') }}</label>

                    <!-- Quick writing & media toolbar -->
                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;align-items:center;">
                        <button type="button" class="btn btn-ghost btn-sm" onclick="insertMd('## ','')">{{ __('見出し2') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="insertMd('### ','')">{{ __('見出し3') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="insertMd('**','**')">{{ __('太字') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="insertMd('- ','')">{{ __('箇条書き') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="insertMd('> {{ __('\',\'\')">引用') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="insertMd('```\n','\n```')">{{ __('コード') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="insertMd('[リンク文字](https://',')')">{{ __('リンク') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="openTableBuilder()">{{ __('📊 表') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="openChartBuilder()">{{ __('📈 グラフ') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="openEmbedModal('video')">{{ __('🎬 動画') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="openEmbedModal('map')">{{ __('🗺️ 地図/SV') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="openEmbedModal('3d')">🧊 3D</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="insertAtCursor('\n```faq\nQ: よくある質問をここに入力\nA: 回答をここに入力します。\n```\n\n')">❓ FAQ</button>
                        <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('inline-image-input').click()">{{ __('📷 画像') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="openImageEditor()">{{ __('✂️ 画像を編集') }}</button>
                        @if(!empty($aiSummary['has_api_key']))
                            <button type="button" class="btn btn-warn btn-sm" onclick="openNanoBananaModal()">{{ __('🍌 Nano Banana 生成') }}</button>
                        @endif
                        <input type="file" id="inline-image-input" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display:none;">
                        <label style="display:inline-flex;align-items:center;gap:4px;font-size:0.78rem;margin:0 4px;color:var(--a-muted);cursor:pointer;" title="{{ __('貼り付け・ドロップ画像に透かしを合成') }}">
                            <input type="checkbox" id="editor-watermark-toggle" @checked($imageSettings['watermark_enabled'])>
                            {{ __('透かし') }}
                        </label>
                        <span style="margin-left:auto;display:inline-flex;gap:4px;">
                            <button type="button" id="mode-btn-edit" class="btn btn-blue btn-sm" onclick="setEditorMode('edit')">{{ __('📝 編集') }}</button>
                            <button type="button" id="mode-btn-split" class="btn btn-ghost btn-sm" onclick="setEditorMode('split')">{{ __('⚡ 2画面ライブ') }}</button>
                            <button type="button" id="mode-btn-preview" class="btn btn-ghost btn-sm" onclick="setEditorMode('preview')">{{ __('👁️ プレビュー') }}</button>
                        </span>
                    </div>

                    <!-- Templates & Download insert bar -->
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;padding:8px 10px;background:var(--a-bg);border:1px solid var(--a-border);border-radius:8px;align-items:center;">
                        <select id="template-picker" style="width:auto;min-width:190px;padding:5px 8px;font-size:0.8rem;">
                            <option value="">{{ __('📋 記事テンプレートを挿入...') }}</option>
                            <option value="feature">{{ __('製品・サービス紹介記事') }}</option>
                            <option value="pc8000">{{ __('PC-8000シリーズ 解析・開発記事') }}</option>
                            <option value="emulator">{{ __('エミュレーター導入・検証記事') }}</option>
                            <option value="release">{{ __('自作ゲーム・ツール配布記事') }}</option>
                        </select>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="applySelectedTemplate()">{{ __('雛形を挿入') }}</button>

                        @if(isset($downloads) && $downloads->isNotEmpty())
                            <select id="download-picker" style="width:auto;min-width:190px;padding:5px 8px;font-size:0.8rem;">
                                <option value="">{{ __('📦 配布ファイルリンクを挿入...') }}</option>
                                @foreach($downloads as $dl)
                                    <option value="[{{ $dl->title }}{{ $dl->version ? ' ' . $dl->version : '' }} {{ __('をダウンロード](/downloads/') }}{{ $dl->slug }}/file)">
                                        {{ $dl->title }} {{ $dl->version ? "({$dl->version})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-ghost btn-sm" onclick="insertSelectedDownload()">{{ __('リンク挿入') }}</button>
                        @endif
                    </div>

                    <div id="upload-feedback" style="display:none;margin-bottom:8px;padding:8px 12px;border-radius:8px;font-size:0.82rem;background:var(--a-bg);border:1px solid var(--a-blue);color:var(--a-text);"></div>

                    <div id="editor-workspace" style="display:grid;grid-template-columns:1fr;gap:12px;">
                        <div id="editor-dropzone" style="position:relative;">
                            <textarea id="content_md" name="content_md" rows="19" required style="font-family:ui-monospace,monospace;">{{ old('content_md', $post->content_md) }}</textarea>
                            <div id="slash-menu" style="display:none;position:absolute;left:12px;bottom:12px;z-index:60;background:var(--a-panel);border:1px solid var(--a-accent);border-radius:10px;padding:6px;box-shadow:0 12px 30px rgba(0,0,0,0.45);min-width:240px;">
                                <div style="font-size:0.72rem;color:var(--a-muted);padding:3px 8px;border-bottom:1px solid var(--a-border);margin-bottom:4px;">{{ __('⚡ スラッシュコマンド（クリックで挿入）') }}</div>
                                <button type="button" class="btn btn-ghost btn-sm" style="width:100%;justify-content:flex-start;margin-bottom:3px;" onclick="runSlash('table')">{{ __('📊 /table — 一覧表ビルダー') }}</button>
                                <button type="button" class="btn btn-ghost btn-sm" style="width:100%;justify-content:flex-start;margin-bottom:3px;" onclick="runSlash('chart')">{{ __('📈 /chart — グラフ作成（棒/折れ線/円）') }}</button>
                                <button type="button" class="btn btn-ghost btn-sm" style="width:100%;justify-content:flex-start;margin-bottom:3px;" onclick="runSlash('video')">{{ __('🎬 /video — 動画埋め込み（YouTube/ニコニコ/MP4）') }}</button>
                                <button type="button" class="btn btn-ghost btn-sm" style="width:100%;justify-content:flex-start;margin-bottom:3px;" onclick="runSlash('map')">{{ __('🗺️ /map — 地図・ストリートビュー埋め込み') }}</button>
                                <button type="button" class="btn btn-ghost btn-sm" style="width:100%;justify-content:flex-start;margin-bottom:3px;" onclick="runSlash('3d')">{{ __('🧊 /3d — 3Dモデルビューアー（GLB/GLTF）') }}</button>
                                <button type="button" class="btn btn-ghost btn-sm" style="width:100%;justify-content:flex-start;margin-bottom:3px;" onclick="runSlash('image')">{{ __('📷 /image — 画像を挿入') }}</button>
                                <button type="button" class="btn btn-ghost btn-sm" style="width:100%;justify-content:flex-start;margin-bottom:3px;" onclick="runSlash('edit-image')">{{ __('✂️ /edit — 簡易画像エディタ') }}</button>
                                @if(!empty($aiSummary['has_api_key']))
                                    <button type="button" class="btn btn-ghost btn-sm" style="width:100%;justify-content:flex-start;" onclick="runSlash('banana')">{{ __('🍌 /banana — Nano Banana 画像生成') }}</button>
                                @endif
                            </div>
                            <div id="drop-overlay" style="display:none;position:absolute;inset:0;background:rgba(29,185,84,0.18);border:2px dashed #22c55e;border-radius:8px;align-items:center;justify-content:center;font-weight:700;font-size:1rem;color:#fff;pointer-events:none;">
                                {{ __('ここに画像をドロップして自動最適化＆挿入') }}
                            </div>
                        </div>
                        <div id="md_preview" style="display:none;background:#f8fcf9;color:#1c2e22;border:1px solid var(--a-border);border-radius:8px;padding:18px;min-height:360px;max-height:560px;overflow:auto;line-height:1.75;"></div>
                    </div>
                    <div style="font-size:0.75rem;color:var(--a-muted);margin-top:6px;">
                        {{ __('💡 ヒント: 行頭で') }} <code>/</code> {{ __('を打つとスラッシュコマンドが開きます。画像の') }} <code>Ctrl+V</code> {{ __('貼付・複数ドロップ・⚡ 2画面ライブ編集にも対応！') }}
                    </div>
                </div>

                <div class="field">
                    <label>{{ __('抜粋（一覧カード・SEO 概要）') }}</label>
                    <textarea id="post_excerpt" name="excerpt" rows="2">{{ old('excerpt', $post->excerpt) }}</textarea>
                </div>
            </div>

            <!-- Gemini AI Article Assistant Card -->
            <div class="card" style="border-color:rgba(56,189,248,0.45);">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                    <h2 style="margin:0;">{{ __('✨ Gemini 記事アシスタント') }}</h2>
                    @if(!empty($aiSummary['has_api_key']))
                        <span class="badge badge-ok">{{ __('API 連携中 (') }}{{ $aiSummary['text_model'] }})</span>
                    @else
                        <span class="badge badge-warn">{{ __('API 未設定（無料コピペ連携モード）') }}</span>
                    @endif
                </div>

                <!-- Realtime Cost Estimator & Monthly Usage Bar -->
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;padding:9px 12px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);font-size:0.78rem;">
                    <div id="ai-cost-estimate" style="color:var(--a-text);">
                        {{ __('💰 料金予測（従量課金目安）を計算中...') }}
                    </div>
                    <div id="ai-monthly-total" style="color:var(--a-muted);">
                        {{ __('今月累計:') }} <strong style="color:var(--a-accent);">{{ __('約') }} {{ number_format($aiSummary['monthly']['jpy'] ?? 0, 2) }} {{ __('円') }}</strong>（{{ $aiSummary['monthly']['calls'] ?? 0 }}{{ __('回）') }}
                    </div>
                </div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
                    <select id="ai-tone" style="width:auto;min-width:190px;padding:6px 10px;font-size:0.82rem;">
                        <option value="retro-story">{{ __('文体：80年代ホビー誌・読み物調') }}</option>
                        <option value="tech-deep">{{ __('文体：技術解説・解析重視') }}</option>
                        <option value="friendly">{{ __('文体：親しみやすいブログ調') }}</option>
                    </select>

                    @if(!empty($aiSummary['has_api_key']))
                        <button type="button" class="btn btn-blue btn-sm" onclick="runGeminiAssist('review')">{{ __('🔍 記事をチェック・校正') }}</button>
                        <button type="button" class="btn btn-primary btn-sm" onclick="runGeminiAssist('expand')">{{ __('🚀 内容を盛る（ボリュームアップ）') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="runGeminiAssist('metadata')">{{ __('🏷️ タイトル・抜粋・タグ提案') }}</button>
                    @else
                        <button type="button" class="btn btn-blue btn-sm" onclick="copyGeminiPrompt('review')">{{ __('📋 チェック用プロンプトをコピー') }}</button>
                        <button type="button" class="btn btn-primary btn-sm" onclick="copyGeminiPrompt('expand')">{{ __('📋 肉付け用プロンプトをコピー') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="copyGeminiPrompt('metadata')">{{ __('📋 タグ・抜粋用プロンプトをコピー') }}</button>
                    @endif

                    <button type="button" id="ai-undo-btn" class="btn btn-warn btn-sm" style="display:none;" onclick="undoAiApply()">{{ __('↩️ AI 適用前に戻す') }}</button>
                </div>

                @if(empty($aiSummary['has_api_key']))
                    <div style="font-size:0.78rem;color:var(--a-muted);margin-bottom:10px;">
                        {{ __('💡 API キーなしでも、上のボタンでコピーしたプロンプトを無料版の') }} <a href="https://gemini.google.com/" target="_blank" rel="noopener">Gemini</a> {{ __('に貼り付けて使えます。ワンクリック自動化したい場合は') }}
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.ai.index') }}">{{ __('AI 設定 (Gemini)') }}</a> {{ __('から API キーを登録してください。') }}
                        @else
                            {{ __('管理者に Gemini API キー設定を依頼してください。') }}
                        @endif
                    </div>
                @else
                    <div style="display:flex;gap:8px;flex-wrap:wrap;font-size:0.76rem;color:var(--a-muted);margin-bottom:10px;">
                        <span>{{ __('Web版 Gemini 用のプロンプトだけコピーしたい場合:') }}</span>
                        <a href="#" onclick="event.preventDefault();copyGeminiPrompt('review')">{{ __('チェック用') }}</a> /
                        <a href="#" onclick="event.preventDefault();copyGeminiPrompt('expand')">{{ __('肉付け用') }}</a> /
                        <a href="#" onclick="event.preventDefault();copyGeminiPrompt('metadata')">{{ __('メタ情報用') }}</a>
                    </div>
                @endif

                <div id="ai-status-box" style="display:none;padding:10px 12px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-blue);font-size:0.84rem;margin-bottom:10px;"></div>
                <div id="ai-result-box" style="display:none;padding:14px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);"></div>
            </div>

            @if($post->exists)
                <!-- Multilingual 10-Language AI Translation Card -->
                <div class="card" style="border-color:rgba(46,229,168,0.45);">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
                        <h2 style="margin:0;">{{ __('🌐 多言語 AI 自動翻訳（最大 10 か国語）') }}</h2>
                        <span class="badge badge-ok">{{ __('原文:') }} {{ ($languages[$post->source_lang ?: 'ja']['flag'] ?? '') . ' ' . ($languages[$post->source_lang ?: 'ja']['native'] ?? __('日本語')) }}</span>
                    </div>
                    <p style="font-size:0.82rem;color:var(--a-muted);margin-bottom:12px;">
                        {{ __('翻訳したい言語を選んでボタンを押すと、Gemini が記事を他国語へ自動翻訳し、言語別ページ（') }}<code>/en/post/...</code> {{ __('等）を自動生成します。') }}
                    </p>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:8px;margin-bottom:12px;">
                        @php $srcLang = $post->source_lang ?: 'ja'; @endphp
                        @foreach($languages ?? [] as $lc => $linfo)
                            @php $tr = ($translationsMap ?? collect())->get($lc); @endphp
                            <div style="padding:8px 10px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);font-size:0.8rem;">
                                <label style="display:flex;align-items:center;gap:6px;margin:0;color:var(--a-text);cursor:pointer;">
                                    @if($lc === $srcLang)
                                        <input type="checkbox" disabled>
                                        <span>{{ $linfo['flag'] }} {{ $linfo['native'] }}</span>
                                    @else
                                        <input type="checkbox" class="tr-lang-chk" value="{{ $lc }}" @checked(in_array($lc, ['en', 'zh', 'ko'], true) && !$tr)>
                                        <span>{{ $linfo['flag'] }} {{ $linfo['native'] }}</span>
                                    @endif
                                </label>
                                <div id="tr-status-{{ $lc }}" style="margin-top:4px;font-size:0.72rem;">
                                    @if($lc === $srcLang)
                                        <span class="badge badge-muted">{{ __('原文') }}</span>
                                    @elseif($tr)
                                        @php $trUrl = ($lc === 'ja' ? '' : '/' . $lc) . ($post->type === 'page' ? '/page/' : '/post/') . $post->slug; @endphp
                                        <span class="badge badge-ok">{{ __('翻訳済み') }}</span>
                                        <a href="{{ $trUrl }}" target="_blank" style="margin-left:4px;">{{ __('開く ↗') }}</a>
                                    @else
                                        <span style="color:var(--a-muted);">{{ __('未翻訳') }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                        <button type="button" id="tr-run-btn" class="btn btn-primary btn-sm" onclick="runBatchTranslate()" @disabled(empty($aiSummary['has_api_key']))>{{ __('🌐 選択した言語へ AI 自動翻訳') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="document.querySelectorAll('.tr-lang-chk').forEach(c=>{{ __('c.checked=true)">他 9 言語をすべて選択') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm" onclick="document.querySelectorAll('.tr-lang-chk').forEach(c=>{{ __('c.checked=false)">選択解除') }}</button>
                    </div>
                    <div id="tr-progress" style="display:none;margin-top:10px;padding:8px 12px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-accent);font-size:0.82rem;"></div>
                </div>
            @endif

            @if($revisions->isNotEmpty())
                <div class="card">
                    <h2>{{ __('リビジョン履歴（過去バージョンへ復元）') }}</h2>
                    <table>
                        <thead><tr><th>{{ __('日時') }}</th><th>{{ __('タイトル') }}</th><th>{{ __('編集者') }}</th><th>{{ __('操作') }}</th></tr></thead>
                        <tbody>
                        @foreach($revisions as $rev)
                            <tr>
                                <td style="color:var(--a-muted);">{{ $rev->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ $rev->title }}</td>
                                <td>{{ $rev->user?->name ?? '—' }}</td>
                                <td>
                                    <button type="submit" form="rev-form-{{ $rev->id }}" class="btn btn-ghost btn-sm" onclick="return confirm({{ json_encode(__('このリビジョンへ復元しますか？')) }});">{{ __('復元') }}</button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div>
            <div class="card">
                <h2>{{ __('公開設定') }}</h2>
                <div class="field">
                    <label>{{ __('執筆言語（原文の言語）') }}</label>
                    <select name="source_lang">
                        @php $curSrcLang = old('source_lang', $post->source_lang ?: 'ja'); @endphp
                        @foreach($languages ?? [] as $lc => $linfo)
                            <option value="{{ $lc }}" @selected($curSrcLang === $lc)>{{ $linfo['flag'] }} {{ $linfo['native'] }} ({{ $lc }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>{{ __('ステータス') }}</label>
                    <select name="status">
                        <option value="draft" @selected(old('status', $post->status) === 'draft')>{{ __('下書き (draft)') }}</option>
                        <option value="pending_review" @selected(old('status', $post->status) === 'pending_review')>{{ __('承認待ち・レビュー依頼 (pending_review)') }}</option>
                        <option value="published" @selected(old('status', $post->status) === 'published')>{{ __('公開 (published)') }}</option>
                        <option value="scheduled" @selected(old('status', $post->status) === 'scheduled')>{{ __('予約公開 (scheduled)') }}</option>
                    </select>
                </div>
                <div class="field">
                    <label>{{ __('スラッグ（URL 末尾・空欄で自動生成）') }}</label>
                    <input type="text" name="slug" class="input" value="{{ old('slug', $post->slug) }}">
                </div>
                <div class="field">
                    <label>{{ __('公開日時（任意）') }}</label>
                    <input type="datetime-local" name="published_at" class="input" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}">
                </div>
                @if($post->type === 'post')
                    <div class="field">
                        <label>{{ __('カテゴリー') }}</label>
                        <select name="category_id">
                            <option value="">{{ __('未分類') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" @selected(old('category_id', $post->category_id) == $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label>{{ __('タグ（複数選択可）') }}</label>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;max-height:110px;overflow:auto;padding:6px;background:var(--a-bg);border:1px solid var(--a-border);border-radius:8px;">
                            @php $selectedTags = old('tags', $post->exists ? $post->tags->pluck('id')->toArray() : []); @endphp
                            @foreach($tags as $t)
                                <label style="display:inline-flex;align-items:center;gap:4px;margin:0;font-size:0.8rem;color:var(--a-text);">
                                    <input type="checkbox" name="tags[]" value="{{ $t->id }}" @checked(in_array($t->id, $selectedTags))> #{{ $t->name }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="field">
                        <label>{{ __('新規タグ（カンマ区切り）') }}</label>
                        <input type="text" id="new_tags_input" name="new_tags" class="input" placeholder="{{ __('例: お知らせ, アップデート') }}">
                    </div>
                    <div class="field" style="display:grid;gap:6px;">
                        <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                            <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $post->is_pinned))> {{ __('先頭に固定表示') }}
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                            <input type="checkbox" name="allow_comments" value="1" @checked(old('allow_comments', $post->allow_comments))> {{ __('コメントを受け付ける') }}
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                            <input type="checkbox" name="disable_ads" value="1" @checked(old('disable_ads', $post->disable_ads))> {{ __('この記事では広告を非表示にする') }}
                        </label>
                    </div>
                @else
                    <div class="field" style="display:grid;gap:6px;">
                        <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;">
                            <input type="checkbox" name="allow_comments" value="1" @checked(old('allow_comments', $post->allow_comments))> {{ __('コメント・メッセージを受け付ける') }}
                        </label>
                    </div>
                @endif

                @if(!empty($aiSummary['has_api_key']))
                    <div class="field" style="padding:10px 12px;border-radius:8px;background:var(--a-bg);border:1px solid rgba(46,229,168,0.4);">
                        <label style="display:flex;align-items:center;gap:8px;color:var(--a-text);margin:0;font-weight:700;cursor:pointer;">
                            <input type="checkbox" name="auto_translate_on_publish" value="1" @checked(old('auto_translate_on_publish', $autoTranslateDefault ?? false))>
                            {{ __('🌐 公開時に他言語へ自動翻訳する') }}
                        </label>
                        <div style="font-size:0.74rem;color:var(--a-muted);margin-top:4px;line-height:1.45;">
                            {{ __('公開ステータスで保存すると、設定済みの対象言語へ自動でAI翻訳を実行します（原文未変更の言語はスキップ）。') }}
                        </div>
                    </div>
                @endif

                <div class="field">
                    <label>{{ __('アイキャッチ画像 URL') }}</label>
                    <div style="display:flex;gap:6px;">
                        <input type="text" id="featured_image" name="featured_image" class="input" value="{{ old('featured_image', $post->featured_image) }}" placeholder="/storage/uploads/...">
                        <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('featured-image-input').click()" title="{{ __('新しい画像をアップロードして設定') }}">UP</button>
                        <input type="file" id="featured-image-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
                    </div>
                    @if($mediaItems->isNotEmpty())
                        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:8px;">
                            @foreach($mediaItems->take(8) as $m)
                                <img src="{{ $m->url }}" alt="{{ $m->original_name }}"
                                     style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:6px;cursor:pointer;border:1px solid var(--a-border);"
                                     onclick="document.getElementById('featured_image').value='{{ $m->url }}'" title="{{ __('クリックでアイキャッチに設定') }}">
                            @endforeach
                        </div>
                    @endif
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">{{ __('保存する') }}</button>
            </div>

            <div class="card">
                <h2>{{ __('SEO 設定（任意）') }}</h2>
                <div class="field">
                    <label>Meta Title</label>
                    <input type="text" name="meta_title" class="input" value="{{ old('meta_title', $post->meta_title) }}">
                </div>
                <div class="field">
                    <label>Meta Description</label>
                    <textarea id="meta_description" name="meta_description" rows="2">{{ old('meta_description', $post->meta_description) }}</textarea>
                </div>
            </div>
        </div>
    </div>
</form>

@foreach($revisions as $rev)
    <form id="rev-form-{{ $rev->id }}" action="{{ route('admin.posts.revisions.restore', [$post, $rev]) }}" method="post" style="display:none;">@csrf</form>
@endforeach

<!-- Nano Banana Image Generation Modal -->
<div id="nanobanana-modal" style="display:none;position:fixed;inset:0;z-index:200;background:rgba(0,0,0,0.72);align-items:center;justify-content:center;padding:16px;">
    <div class="card" style="width:100%;max-width:680px;max-height:92vh;overflow:auto;margin:0;border-color:#f59e0b;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h2 style="margin:0;">{{ __('🍌 Nano Banana 画像生成（') }}{{ $aiSummary['image_model'] ?? 'gemini-3.1-flash-image' }}）</h2>
            <button type="button" class="btn btn-ghost btn-sm" onclick="closeNanoBananaModal()">{{ __('✕ 閉じる') }}</button>
        </div>
        <p style="font-size:0.82rem;color:var(--a-muted);margin-bottom:12px;">
            {{ __('記事のアイキャッチや挿絵を AI で生成し、メディアライブラリへ自動保存します（目安: 約') }} {{ \App\Services\GeminiService::formatCost((float) ($aiSummary['image_pricing']['image_usd'] ?? 0.039), $aiSummary['currency'] ?? null) }} / {{ __('枚）。') }}
        </p>

        <div class="field">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;">
                <label style="margin:0;">{{ __('生成プロンプト（日本語・英語どちらもOK）') }}</label>
                <button type="button" class="btn btn-ghost btn-sm" onclick="fillPromptFromArticle()">{{ __('記事タイトルから自動入力') }}</button>
            </div>
            <textarea id="nb-prompt" rows="3" placeholder="{{ __('例: 明るいカフェのテーブルでノートPCを開き、コーヒーを楽しむビジネスパーソンの写真') }}"></textarea>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr auto;gap:10px;align-items:end;margin-bottom:12px;">
            <div class="field" style="margin:0;">
                <label>{{ __('比率（アスペクト比）') }}</label>
                <select id="nb-ratio">
                    <option value="16:9">{{ __('16:9（アイキャッチ・横長）') }}</option>
                    <option value="4:3">{{ __('4:3（記事挿絵・標準）') }}</option>
                    <option value="1:1">{{ __('1:1（正方形・アイコン）') }}</option>
                    <option value="3:4">{{ __('3:4（縦長）') }}</option>
                </select>
            </div>
            <div class="field" style="margin:0;">
                <label>{{ __('画風・テイスト') }}</label>
                <select id="nb-style">
                    <option value="retro-illustration">{{ __('エディトリアル・イラスト') }}</option>
                    <option value="pixel-art">{{ __('8-bit / 16-bit ピクセルアート') }}</option>
                    <option value="photo">{{ __('明るいスタジオ写真風') }}</option>
                    <option value="diagram">{{ __('図解・フラットイラスト風') }}</option>
                </select>
            </div>
            <label style="display:inline-flex;align-items:center;gap:5px;font-size:0.8rem;margin-bottom:8px;cursor:pointer;">
                <input type="checkbox" id="nb-watermark"> {{ __('透かし') }}
            </label>
        </div>

        <div style="display:flex;gap:10px;align-items:center;margin-bottom:12px;">
            <button type="button" id="nb-generate-btn" class="btn btn-warn" onclick="runNanoBanana()">{{ __('🍌 画像を生成する') }}</button>
            <span id="nb-status" style="font-size:0.82rem;color:var(--a-muted);"></span>
        </div>

        <div id="nb-result" style="display:none;border-top:1px solid var(--a-border);padding-top:12px;">
            <img id="nb-preview-img" src="" alt="Generated" style="width:100%;max-height:320px;object-fit:contain;border-radius:8px;border:1px solid var(--a-border);background:#000;margin-bottom:10px;">
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn btn-primary btn-sm" onclick="useNbImage('body')">{{ __('📝 本文へ挿入') }}</button>
                <button type="button" class="btn btn-blue btn-sm" onclick="useNbImage('featured')">{{ __('🖼️ アイキャッチに設定') }}</button>
                <button type="button" class="btn btn-ghost btn-sm" onclick="editNbImage()">{{ __('✂️ この画像をさらに編集') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Lightweight Browser Image Editor Modal (Free / No API required) -->
<div id="img-editor-modal" style="display:none;position:fixed;inset:0;z-index:210;background:rgba(0,0,0,0.78);align-items:center;justify-content:center;padding:14px;">
    <div class="card" style="width:100%;max-width:860px;max-height:94vh;overflow:auto;margin:0;border-color:var(--a-accent);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
            <h2 style="margin:0;">{{ __('✂️ 簡易画像エディタ（回転・トリミング・枠/矢印注釈）') }}</h2>
            <button type="button" class="btn btn-ghost btn-sm" onclick="closeImageEditor()">{{ __('✕ 閉じる') }}</button>
        </div>

        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;padding:8px 10px;background:var(--a-bg);border:1px solid var(--a-border);border-radius:8px;">
            <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('ie-file-input').click()">{{ __('📂 画像を開く') }}</button>
            <input type="file" id="ie-file-input" accept="image/*" style="display:none;">
            <button type="button" class="btn btn-ghost btn-sm" onclick="ieRotate(-90)">{{ __('↺ 左90°') }}</button>
            <button type="button" class="btn btn-ghost btn-sm" onclick="ieRotate(90)">{{ __('↻ 右90°') }}</button>
            <span style="color:var(--a-border);">|</span>
            <button type="button" id="ie-mode-crop" class="btn btn-blue btn-sm" onclick="ieSetMode('crop')">{{ __('✂️ 切り抜き') }}</button>
            <button type="button" id="ie-mode-rect" class="btn btn-ghost btn-sm" onclick="ieSetMode('rect')">{{ __('🟥 赤枠') }}</button>
            <button type="button" id="ie-mode-arrow" class="btn btn-ghost btn-sm" onclick="ieSetMode('arrow')">{{ __('↗️ 矢印') }}</button>
            <button type="button" class="btn btn-ghost btn-sm" onclick="ieUndo()">{{ __('↩️ 元に戻す') }}</button>
            <span id="ie-dim" style="margin-left:auto;font-size:0.76rem;color:var(--a-muted);"></span>
        </div>

        <div style="background:#05080a;border:1px solid var(--a-border);border-radius:8px;padding:10px;text-align:center;min-height:300px;display:flex;align-items:center;justify-content:center;overflow:auto;">
            <canvas id="ie-canvas" style="max-width:100%;max-height:55vh;cursor:crosshair;display:none;"></canvas>
            <div id="ie-placeholder" style="color:var(--a-muted);font-size:0.9rem;">
                {{ __('「📂 画像を開く」からファイルを選ぶか、ここに画像を') }} <code>Ctrl+V</code> {{ __('で貼り付けてください。') }}
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:12px;">
            <span id="ie-hint" style="font-size:0.78rem;color:var(--a-muted);">{{ __('ドラッグして範囲を指定（切り抜き／赤枠／矢印）できます。') }}</span>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn btn-primary btn-sm" onclick="ieSaveAndUpload(false)">{{ __('💾 保存して本文へ挿入') }}</button>
                <button type="button" class="btn btn-blue btn-sm" onclick="ieSaveAndUpload(true)">{{ __('🖼️ 保存してアイキャッチに設定') }}</button>
            </div>
        </div>
    </div>
</div>
<!-- Visual Table Builder Modal -->
<div id="table-builder-modal" style="display:none;position:fixed;inset:0;z-index:215;background:rgba(0,0,0,0.75);align-items:center;justify-content:center;padding:14px;">
    <div class="card" style="width:100%;max-width:780px;max-height:92vh;overflow:auto;margin:0;border-color:var(--a-accent);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h2 style="margin:0;">{{ __('📊 ビジュアル一覧表ビルダー（Excel コピペ対応）') }}</h2>
            <button type="button" class="btn btn-ghost btn-sm" onclick="closeTableBuilder()">{{ __('✕ 閉じる') }}</button>
        </div>

        <div class="field" style="background:var(--a-bg);padding:10px;border-radius:8px;border:1px solid var(--a-border);">
            <label>{{ __('Excel / スプレッドシート / CSV から一発変換（タブまたはカンマ区切りを貼り付け）') }}</label>
            <div style="display:flex;gap:8px;align-items:flex-start;">
                <textarea id="tb-paste" rows="2" placeholder="{{ __('プラン&#9;月額&#9;特徴&#10;ライト&#9;1,980円&#9;基本機能') }}" style="font-size:0.8rem;"></textarea>
                <button type="button" class="btn btn-blue btn-sm" style="white-space:nowrap;" onclick="tbImportPaste()">{{ __('表に展開') }}</button>
            </div>
        </div>
        @if(!empty($aiSummary['has_api_key']))
            <div class="field" style="background:var(--a-bg);padding:10px;border-radius:8px;border:1px solid rgba(56,189,248,0.45);">
                <label>{{ __('✨ Gemini に自然な言葉から比較表を自動作成させる') }}</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="text" id="tb-ai-prompt" class="input" placeholder="{{ __('例: 3つの料金プラン（ライト・スタンダード・プロ）の機能比較表を作って') }}" style="font-size:0.82rem;">
                    <button type="button" id="tb-ai-btn" class="btn btn-blue btn-sm" style="white-space:nowrap;" onclick="runAiVisual('table')">{{ __('✨ AIで生成') }}</button>
                </div>
            </div>
        @endif

        <div style="display:flex;gap:6px;margin-bottom:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-ghost btn-sm" onclick="tbAddRow()">{{ __('+ 行を追加') }}</button>
            <button type="button" class="btn btn-ghost btn-sm" onclick="tbAddCol()">{{ __('+ 列を追加') }}</button>
            <button type="button" class="btn btn-ghost btn-sm" onclick="tbRemoveRow()">{{ __('- 最終行を削除') }}</button>
            <button type="button" class="btn btn-ghost btn-sm" onclick="tbRemoveCol()">{{ __('- 最終列を削除') }}</button>
        </div>

        <div id="tb-grid-wrap" style="overflow:auto;margin-bottom:12px;"></div>

        <div style="display:flex;justify-content:flex-end;gap:8px;">
            <button type="button" class="btn btn-primary" onclick="tbInsertToEditor()">{{ __('📊 この一覧表を本文へ挿入') }}</button>
        </div>
    </div>
</div>

<!-- Visual Chart Builder Modal -->
<div id="chart-builder-modal" style="display:none;position:fixed;inset:0;z-index:215;background:rgba(0,0,0,0.75);align-items:center;justify-content:center;padding:14px;">
    <div class="card" style="width:100%;max-width:820px;max-height:94vh;overflow:auto;margin:0;border-color:var(--a-blue);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h2 style="margin:0;">{{ __('📈 ビジュアルグラフビルダー（棒・折れ線・円・ドーナツ）') }}</h2>
            <button type="button" class="btn btn-ghost btn-sm" onclick="closeChartBuilder()">{{ __('✕ 閉じる') }}</button>
        </div>

        @if(!empty($aiSummary['has_api_key']))
            <div class="field" style="background:var(--a-bg);padding:10px;border-radius:8px;border:1px solid rgba(56,189,248,0.45);margin-bottom:10px;">
                <label>{{ __('✨ Gemini にデータメモからグラフを自動生成させる') }}</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="text" id="cb-ai-prompt" class="input" placeholder="{{ __('例: 四半期ごとの売上推移（Q1〜Q4）を棒グラフにして') }}" style="font-size:0.82rem;">
                    <button type="button" id="cb-ai-btn" class="btn btn-blue btn-sm" style="white-space:nowrap;" onclick="runAiVisual('chart')">{{ __('✨ AIで生成') }}</button>
                </div>
            </div>
        @endif

        <div class="grid-4" style="margin-bottom:10px;">
            <div class="field" style="margin:0;">
                <label>{{ __('グラフの種類') }}</label>
                <select id="cb-type" onchange="cbUpdatePreview()">
                    <option value="bar">{{ __('棒グラフ (Bar)') }}</option>
                    <option value="line">{{ __('折れ線グラフ (Line)') }}</option>
                    <option value="pie">{{ __('円グラフ (Pie)') }}</option>
                    <option value="doughnut">{{ __('ドーナツグラフ (Doughnut)') }}</option>
                </select>
            </div>
            <div class="field" style="margin:0;">
                <label>{{ __('グラフタイトル') }}</label>
                <input type="text" id="cb-title" class="input" value="四半期別アクセス推移" oninput="cbUpdatePreview()">
            </div>
            <div class="field" style="margin:0;">
                <label>{{ __('系列名（凡例）') }}</label>
                <input type="text" id="cb-series" class="input" value="発売時定価" oninput="cbUpdatePreview()">
            </div>
            <div class="field" style="margin:0;">
                <label>{{ __('単位（任意）') }}</label>
                <input type="text" id="cb-unit" class="input" value="千円" placeholder="{{ __('円 / % / MHz') }}" oninput="cbUpdatePreview()">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:280px minmax(0,1fr);gap:14px;align-items:start;">
            <div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <strong style="font-size:0.82rem;">{{ __('項目と数値') }}</strong>
                    <button type="button" class="btn btn-ghost btn-sm" onclick="cbAddRow()">{{ __('+ 追加') }}</button>
                </div>
                <div id="cb-rows" style="display:grid;gap:6px;max-height:260px;overflow:auto;"></div>
            </div>
            <div style="background:#ffffff;border-radius:10px;padding:12px;border:1px solid var(--a-border);text-align:center;">
                <div id="cb-preview-title" style="color:#1c2e22;font-weight:800;font-size:0.95rem;margin-bottom:6px;"></div>
                <canvas id="cb-preview-canvas" width="520" height="270" style="width:100%;height:auto;"></canvas>
                <div id="cb-preview-legend" style="display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin-top:8px;font-size:0.76rem;color:#526f5c;"></div>
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:12px;">
            <button type="button" class="btn btn-primary" onclick="cbInsertToEditor()">{{ __('📈 このグラフを本文へ挿入') }}</button>
        </div>
    </div>
</div>

<!-- Rich Media Embed Modal (Video / Map / Street View / 3D Model) -->
<div id="rich-embed-modal" style="display:none;position:fixed;inset:0;z-index:216;background:rgba(0,0,0,0.75);align-items:center;justify-content:center;padding:14px;">
    <div class="card" style="width:100%;max-width:640px;max-height:92vh;overflow:auto;margin:0;border-color:var(--a-accent);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <h2 style="margin:0;">{{ __('🧩 リッチメディア埋め込み（動画・地図・ストリートビュー・3D）') }}</h2>
            <button type="button" class="btn btn-ghost btn-sm" onclick="closeEmbedModal()">{{ __('✕ 閉じる') }}</button>
        </div>

        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px;">
            <button type="button" id="em-tab-video" class="btn btn-blue btn-sm" onclick="switchEmbedTab('video')">{{ __('🎬 動画') }}</button>
            <button type="button" id="em-tab-map" class="btn btn-ghost btn-sm" onclick="switchEmbedTab('map')">{{ __('🗺️ 地図') }}</button>
            <button type="button" id="em-tab-streetview" class="btn btn-ghost btn-sm" onclick="switchEmbedTab('streetview')">{{ __('🚶 ストリートビュー') }}</button>
            <button type="button" id="em-tab-3d" class="btn btn-ghost btn-sm" onclick="switchEmbedTab('3d')">{{ __('🧊 3Dモデル') }}</button>
        </div>

        <!-- Video Pane -->
        <div id="em-pane-video">
            <div class="field">
                <label>{{ __('動画 URL（YouTube / ニコニコ動画 / MP4・WebM URL）*') }}</label>
                <input type="text" id="em-video-url" class="input" placeholder="{{ __('https://www.youtube.com/watch?v=... または https://www.nicovideo.jp/watch/sm...') }}">
            </div>
            <div class="field">
                <label>{{ __('またはローカル動画（MP4 / WebM・最大 32MB）をアップロード') }}</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="file" id="em-video-file" accept=".mp4,.webm,video/mp4,video/webm" class="input">
                    <button type="button" class="btn btn-ghost btn-sm" style="white-space:nowrap;" onclick="uploadRichAsset('video')">{{ __('アップロード') }}</button>
                </div>
            </div>
            <div class="field">
                <label>{{ __('キャプション（任意）') }}</label>
                <input type="text" id="em-video-cap" class="input" placeholder="{{ __('例: サービス紹介プロモーション動画') }}">
            </div>
            <button type="button" class="btn btn-primary" onclick="insertRichEmbed('video')">{{ __('🎬 動画を本文へ挿入') }}</button>
        </div>

        <!-- Map Pane -->
        <div id="em-pane-map" style="display:none;">
            <div class="field">
                <label>{{ __('場所名・住所・または緯度経度 *') }}</label>
                <input type="text" id="em-map-query" class="input" placeholder="{{ __('例: 仙台駅 / 秋葉原ラジオ会館 / 38.2601,140.8824') }}">
            </div>
            <div class="grid-2">
                <div class="field">
                    <label>{{ __('ズーム倍率（3〜20）') }}</label>
                    <input type="number" id="em-map-zoom" class="input" min="3" max="20" value="15">
                </div>
                <div class="field">
                    <label>{{ __('キャプション（任意）') }}</label>
                    <input type="text" id="em-map-cap" class="input" placeholder="{{ __('例: 店舗・オフィスのアクセス地図') }}">
                </div>
            </div>
            <button type="button" class="btn btn-primary" onclick="insertRichEmbed('map')">{{ __('🗺️ 地図を本文へ挿入') }}</button>
        </div>

        <!-- Street View Pane -->
        <div id="em-pane-streetview" style="display:none;">
            <div class="field">
                <label>{{ __('Google マップのストリートビュー URL を貼り付け（自動で座標・方角を抽出）') }}</label>
                <input type="text" id="em-sv-url" class="input" placeholder="https://www.google.com/maps/@38.260132,140.882437,3a,75y,90h,90t/...">
            </div>
            <div class="grid-3">
                <div class="field"><label>{{ __('緯度 (lat・任意)') }}</label><input type="text" id="em-sv-lat" class="input" placeholder="38.260132"></div>
                <div class="field"><label>{{ __('経度 (lng・任意)') }}</label><input type="text" id="em-sv-lng" class="input" placeholder="140.882437"></div>
                <div class="field"><label>{{ __('方角 (0〜360°)') }}</label><input type="number" id="em-sv-heading" class="input" value="0"></div>
            </div>
            <div class="field">
                <label>{{ __('キャプション（任意）') }}</label>
                <input type="text" id="em-sv-cap" class="input" placeholder="{{ __('例: 仙台駅西口ペデストリアンデッキ') }}">
            </div>
            <button type="button" class="btn btn-primary" onclick="insertRichEmbed('streetview')">{{ __('🚶 ストリートビューを挿入') }}</button>
        </div>

        <!-- 3D Model Pane -->
        <div id="em-pane-3d" style="display:none;">
            <div class="field">
                <label>{{ __('3D モデル（.glb / .gltf・最大 32MB）をアップロード') }}</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="file" id="em-3d-file" accept=".glb,.gltf" class="input">
                    <button type="button" class="btn btn-ghost btn-sm" style="white-space:nowrap;" onclick="uploadRichAsset('3d')">{{ __('アップロード') }}</button>
                </div>
            </div>
            <div class="field">
                <label>{{ __('3D モデル URL（アップロードすると自動入力されます）*') }}</label>
                <input type="text" id="em-3d-src" class="input" placeholder="/storage/uploads/2026/12/model.glb">
            </div>
            <div class="field">
                <label>{{ __('キャプション') }}</label>
                <input type="text" id="em-3d-cap" class="input" placeholder="{{ __('例: 製品プロトタイプ 3Dモデル（ドラッグで360°回転）') }}">
            </div>
            <div class="field">
                <label style="display:inline-flex;align-items:center;gap:6px;color:var(--a-text);cursor:pointer;">
                    <input type="checkbox" id="em-3d-rotate" checked> {{ __('自動回転を有効にする') }}
                </label>
            </div>
            <button type="button" class="btn btn-primary" onclick="insertRichEmbed('3d')">{{ __('🧊 3D ビューアーを本文へ挿入') }}</button>
        </div>

        <div id="em-status" style="display:none;margin-top:10px;padding:8px 10px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-blue);font-size:0.8rem;"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;
const MEDIA_UPLOAD_URL = '{{ route("admin.media.store") }}';
const AUTOSAVE_KEY = 'yap_autosave_{{ $post->exists ? "post_" . $post->id : "new_" . $post->type }}';

const ARTICLE_TEMPLATES = {
    feature: `## はじめに\n\n今回はテーマの概要と背景について解説します。\n\n## 今回の検証・テーマ\n\n- 対象環境・バージョン：
    pc8000: `## 概要\n\n技術的な検証・開発メモのまとめです。\n\n## 技術ポイント\n\n- 使用技術・フレームワーク：\n- 画面モード / VRAM 構成：\n\n## 実装・検証結果\n\nここに手順や画面写真（Ctrl+V で貼り付け可）を入れます。\n\n## 今後の課題\n\n- \n`,
    emulator: `## 今回試したエミュレーター\n\n- ソフト名：\n- 動作環境（Windows / Linux 等）：\n\n## 導入・設定のポイント\n\n1. ROM / ディスクイメージの準備\n2. 画面・サウンド設定\n\n## 実際に動かしてみた感想\n\n`,
    release: `## 配布ファイルの概要\n\n今回公開する自作ソフト／ツールの紹介です。\n\n- 対象機種：\n- バージョン：v1.0.0\n\n## ダウンロード\n\n（※上の「配布ファイルリンクを挿入」からリンクを差し込んでください）\n\n## 遊び方・使い方\n\n1. \n2. \n\n## 開発裏話（生成AI活用メモ）\n\n`
};

function insertMd(before, after) {
    const el = document.getElementById('content_md');
    const s = el.selectionStart, e = el.selectionEnd;
    const sel = el.value.substring(s, e);
    el.value = el.value.substring(0, s) + before + sel + after + el.value.substring(e);
    el.focus();
    el.selectionStart = s + before.length;
    el.selectionEnd = s + before.length + sel.length;
    scheduleAutosave();
}

function insertAtCursor(text) {
    const el = document.getElementById('content_md');
    const s = el.selectionStart, e = el.selectionEnd;
    el.value = el.value.substring(0, s) + text + el.value.substring(e);
    el.focus();
    const pos = s + text.length;
    el.selectionStart = pos;
    el.selectionEnd = pos;
    scheduleAutosave();
}

function applySelectedTemplate() {
    const key = document.getElementById('template-picker').value;
    if (!key || !ARTICLE_TEMPLATES[key]) return;
    const ta = document.getElementById('content_md');
    if (ta.value.trim() !== '' && !confirm('現在の本文の末尾にテンプレートを追記しますか？')) {
        return;
    }
    const prefix = ta.value.trim() !== '' ? '\n\n' : '';
    ta.value += prefix + ARTICLE_TEMPLATES[key];
    document.getElementById('template-picker').value = '';
    scheduleAutosave();
}

function insertSelectedDownload() {
    const picker = document.getElementById('download-picker');
    if (!picker || !picker.value) return;
    insertAtCursor('\n' + picker.value + '\n');
    picker.value = '';
}

function showUploadFeedback(msg, isError = false) {
    const box = document.getElementById('upload-feedback');
    box.style.display = 'block';
    box.style.borderColor = isError ? '#ef4444' : '#22c55e';
    box.innerHTML = msg;
}

async function uploadImageFile(file, asFeatured = false) {
    const fd = new FormData();
    const name = file.name && file.name !== 'image.png'
        ? file.name
        : 'pasted-' + new Date().toISOString().replace(/[:.]/g, '-') + '.png';
    fd.append('file', file, name);
    const wm = document.getElementById('editor-watermark-toggle');
    fd.append('apply_watermark', wm && wm.checked ? '1' : '0');

    showUploadFeedback(`⏳ 「${name}」をアップロード・自動最適化中...`);

    try {
        const res = await fetch(MEDIA_UPLOAD_URL, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Accept': 'application/json'
            },
            body: fd
        });
        const data = await res.json();
        if (!res.ok) {
            showUploadFeedback(`❌ アップロード失敗: ${data.error || data.message || @json(__('エラーが発生しました'))}`, true);
            return;
        }

        if (asFeatured) {
            document.getElementById('featured_image').value = data.url;
            showUploadFeedback(`✅ アイキャッチに設定しました: <code>${data.url}</code> (${data.width}×${data.height} / ${data.size_kb}KB)`);
            return;
        }

        const alt = (data.original_name || 'image').replace(/\.[^.]+$/, '');
        let md = `\n![${alt}](${data.url})\n`;
        insertAtCursor(md);

        const tags = [];
        if (data.resized) tags.push(`リサイズ済 ${data.width}×${data.height}`);
        if (data.watermarked) tags.push(@json(__('透かし合成済')));
        let info = `✅ 挿入完了: <code>${data.url}</code> (${data.size_kb}KB${tags.length ? ' / ' + tags.join(@json(__('・'))) : ''})`;
        if (data.exif_summary) {
            const safeExif = data.exif_summary.replace(/'/g, "\\'");
            info += `<br>📷 EXIF検出: ${data.exif_summary} <button type="button" class="btn btn-ghost btn-sm" style="margin-left:6px;padding:2px 8px;" onclick="insertAtCursor('*📷 ${safeExif}*\\n')">キャプション追記</button>`;
        }
        showUploadFeedback(info);
    } catch (e) {
        showUploadFeedback(@json(__('❌ 通信エラーが発生しました。')), true);
    }
}

// Clipboard paste (Ctrl+V) in editor
document.getElementById('content_md').addEventListener('paste', async (e) => {
    const items = e.clipboardData?.items;
    if (!items) return;
    const files = [];
    for (const item of items) {
        if (item.type && item.type.startsWith('image/')) {
            const f = item.getAsFile();
            if (f) files.push(f);
        }
    }
    if (files.length > 0) {
        e.preventDefault();
        for (const f of files) {
            await uploadImageFile(f, false);
        }
    }
});

// Drag & drop multiple images onto editor
const dropzone = document.getElementById('editor-dropzone');
const dropOverlay = document.getElementById('drop-overlay');
['dragenter', 'dragover'].forEach(ev => {
    dropzone.addEventListener(ev, (e) => {
        e.preventDefault();
        dropOverlay.style.display = 'flex';
    });
});
['dragleave', 'drop'].forEach(ev => {
    dropzone.addEventListener(ev, (e) => {
        e.preventDefault();
        dropOverlay.style.display = 'none';
    });
});
dropzone.addEventListener('drop', async (e) => {
    const files = Array.from(e.dataTransfer?.files || []).filter(f => f.type.startsWith('image/'));
    for (const f of files) {
        await uploadImageFile(f, false);
    }
});

// Inline image button & featured image button
document.getElementById('inline-image-input').addEventListener('change', async (e) => {
    const files = Array.from(e.target.files || []);
    for (const f of files) {
        await uploadImageFile(f, false);
    }
    e.target.value = '';
});
document.getElementById('featured-image-input').addEventListener('change', async (e) => {
    const f = e.target.files?.[0];
    if (f) await uploadImageFile(f, true);
    e.target.value = '';
});

// LocalStorage Autosave
let autosaveTimer = null;
function scheduleAutosave() {
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(() => {
        const payload = {
            title: document.getElementById('post_title').value,
            content_md: document.getElementById('content_md').value,
            excerpt: document.getElementById('post_excerpt').value,
            saved_at: new Date().toLocaleTimeString('ja-JP')
        };
        try {
            localStorage.setItem(AUTOSAVE_KEY, JSON.stringify(payload));
            document.getElementById('autosave-status').textContent = `💾 自動保存済み (${payload.saved_at})`;
        } catch (_) {}
    }, 2500);
}
['post_title', 'content_md', 'post_excerpt'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', scheduleAutosave);
});
document.getElementById('post-editor-form').addEventListener('submit', () => {
    try { localStorage.removeItem(AUTOSAVE_KEY); } catch (_) {}
});

// Check existing autosave on load
(function checkAutosave() {
    try {
        const raw = localStorage.getItem(AUTOSAVE_KEY);
        if (!raw) return;
        const data = JSON.parse(raw);
        const curTitle = document.getElementById('post_title').value;
        const curBody = document.getElementById('content_md').value;
        if ((data.content_md && data.content_md !== curBody) || (data.title && data.title !== curTitle)) {
            document.getElementById('autosave-restore-banner').style.display = 'flex';
        }
    } catch (_) {}
})();

function restoreAutosave() {
    try {
        const data = JSON.parse(localStorage.getItem(AUTOSAVE_KEY) || '{}');
        if (data.title !== undefined) document.getElementById('post_title').value = data.title;
        if (data.content_md !== undefined) document.getElementById('content_md').value = data.content_md;
        if (data.excerpt !== undefined) document.getElementById('post_excerpt').value = data.excerpt;
        document.getElementById('autosave-restore-banner').style.display = 'none';
        document.getElementById('autosave-status').textContent = @json(__('💾 自動保存から復元しました'));
    } catch (_) {}
}
function discardAutosave() {
    try { localStorage.removeItem(AUTOSAVE_KEY); } catch (_) {}
    document.getElementById('autosave-restore-banner').style.display = 'none';
}

let currentEditorMode = 'edit';
let livePreviewTimer = null;

function setEditorMode(mode) {
    currentEditorMode = mode;
    const ws = document.getElementById('editor-workspace');
    const dz = document.getElementById('editor-dropzone');
    const pv = document.getElementById('md_preview');
    ['edit', 'split', 'preview'].forEach(m => {
        const b = document.getElementById('mode-btn-' + m);
        if (b) b.className = m === mode ? 'btn btn-blue btn-sm' : 'btn btn-ghost btn-sm';
    });

    if (mode === 'edit') {
        ws.style.gridTemplateColumns = '1fr';
        dz.style.display = 'block';
        pv.style.display = 'none';
    } else if (mode === 'split') {
        ws.style.gridTemplateColumns = 'minmax(0,1fr) minmax(0,1fr)';
        dz.style.display = 'block';
        pv.style.display = 'block';
        refreshLivePreview();
    } else {
        ws.style.gridTemplateColumns = '1fr';
        dz.style.display = 'none';
        pv.style.display = 'block';
        refreshLivePreview();
    }
}

async function refreshLivePreview() {
    const ta = document.getElementById('content_md');
    const pv = document.getElementById('md_preview');
    if (pv.style.display === 'none') return;
    try {
        const res = await fetch('{{ route("admin.markdown.preview") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ markdown: ta.value })
        });
        const data = await res.json();
        pv.innerHTML = data.html;
        renderPreviewCharts(pv);
    } catch (_) {}
}

document.getElementById('content_md').addEventListener('input', () => {
    if (currentEditorMode === 'split') {
        clearTimeout(livePreviewTimer);
        livePreviewTimer = setTimeout(refreshLivePreview, 350);
    }
    // Detect slash command on current line
    const ta = document.getElementById('content_md');
    const pos = ta.selectionStart;
    const lineStart = ta.value.lastIndexOf('\n', pos - 1) + 1;
    const curLine = ta.value.slice(lineStart, pos);
    document.getElementById('slash-menu').style.display = curLine === '/' ? 'block' : 'none';
});

function runSlash(cmd) {
    const ta = document.getElementById('content_md');
    const pos = ta.selectionStart;
    const lineStart = ta.value.lastIndexOf('\n', pos - 1) + 1;
    if (ta.value.slice(lineStart, pos) === '/') {
        ta.value = ta.value.slice(0, lineStart) + ta.value.slice(pos);
        ta.selectionStart = ta.selectionEnd = lineStart;
    }
    document.getElementById('slash-menu').style.display = 'none';
    if (cmd === 'table') openTableBuilder();
    else if (cmd === 'chart') openChartBuilder();
    else if (cmd === 'video') openEmbedModal('video');
    else if (cmd === 'map') openEmbedModal('map');
    else if (cmd === '3d') openEmbedModal('3d');
    else if (cmd === 'image') document.getElementById('inline-image-input').click();
    else if (cmd === 'edit-image') openImageEditor();
    else if (cmd === 'banana' && typeof openNanoBananaModal === 'function') openNanoBananaModal();
}

// ===== Rich Embed Modal (Video / Map / Street View / 3D) & AI Visual Generator =====
const MEDIA_ASSET_URL = '{{ route("admin.media.asset") }}';
const AI_VISUAL_URL = '{{ route("admin.ai.generate_visual") }}';

function openEmbedModal(tab = 'video') {
    document.getElementById('rich-embed-modal').style.display = 'flex';
    switchEmbedTab(tab);
}
function closeEmbedModal() {
    document.getElementById('rich-embed-modal').style.display = 'none';
}
function switchEmbedTab(tab) {
    ['video', 'map', 'streetview', '3d'].forEach(t => {
        document.getElementById('em-pane-' + t).style.display = t === tab ? 'block' : 'none';
        document.getElementById('em-tab-' + t).className = t === tab ? 'btn btn-blue btn-sm' : 'btn btn-ghost btn-sm';
    });
    document.getElementById('em-status').style.display = 'none';
}
async function uploadRichAsset(kind) {
    const inp = document.getElementById(kind === '3d' ? 'em-3d-file' : 'em-video-file');
    const st = document.getElementById('em-status');
    const f = inp.files?.[0];
    if (!f) { st.style.display = 'block'; st.textContent = @json(__('ファイルを選択してください。')); return; }
    st.style.display = 'block';
    st.textContent = `⏳ 「${f.name}」をアップロード中...`;
    const fd = new FormData();
    fd.append('file', f);
    try {
        const res = await fetch(MEDIA_ASSET_URL, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: fd
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            st.textContent = '❌ ' + (data.error || data.message || @json(__('アップロード失敗')));
            return;
        }
        if (kind === '3d') document.getElementById('em-3d-src').value = data.url;
        else document.getElementById('em-video-url').value = data.url;
        st.textContent = `✅ アップロード完了: ${data.url} (${data.size_kb} KB)`;
    } catch (e) {
        st.textContent = @json(__('❌ 通信エラーが発生しました。'));
    }
}
function insertRichEmbed(kind) {
    let block = '';
    if (kind === 'video') {
        const url = document.getElementById('em-video-url').value.trim();
        if (!url) return alert(@json(__('動画 URL を入力してください')));
        block = '\n```video\n' + JSON.stringify({ url, caption: document.getElementById('em-video-cap').value.trim() }) + '\n```\n\n';
    } else if (kind === 'map') {
        const query = document.getElementById('em-map-query').value.trim();
        if (!query) return alert(@json(__('場所名または座標を入力してください')));
        block = '\n```map\n' + JSON.stringify({ query, zoom: Number(document.getElementById('em-map-zoom').value) || 15, caption: document.getElementById('em-map-cap').value.trim() }) + '\n```\n\n';
    } else if (kind === 'streetview') {
        const url = document.getElementById('em-sv-url').value.trim();
        const lat = document.getElementById('em-sv-lat').value.trim();
        const lng = document.getElementById('em-sv-lng').value.trim();
        if (!url && (!lat || !lng)) return alert(@json(__('ストリートビュー URL または緯度・経度を入力してください')));
        const spec = { caption: document.getElementById('em-sv-cap').value.trim(), heading: Number(document.getElementById('em-sv-heading').value) || 0 };
        if (url) spec.url = url;
        if (lat && lng) { spec.lat = Number(lat); spec.lng = Number(lng); }
        block = '\n```streetview\n' + JSON.stringify(spec) + '\n```\n\n';
    } else if (kind === '3d') {
        const src = document.getElementById('em-3d-src').value.trim();
        if (!src) return alert(@json(__('3D モデル（.glb / .gltf）をアップロードまたは URL を入力してください')));
        block = '\n```3d\n' + JSON.stringify({ src, caption: document.getElementById('em-3d-cap').value.trim(), auto_rotate: document.getElementById('em-3d-rotate').checked }) + '\n```\n\n';
    }
    insertAtCursor(block);
    closeEmbedModal();
    if (currentEditorMode === 'split') refreshLivePreview();
}

async function runAiVisual(kind) {
    const inp = document.getElementById(kind === 'chart' ? 'cb-ai-prompt' : 'tb-ai-prompt');
    const btn = document.getElementById(kind === 'chart' ? 'cb-ai-btn' : 'tb-ai-btn');
    const instruction = inp?.value?.trim() || '';
    if (instruction.length < 3) return alert(@json(__('作りたい表やグラフの内容を入力してください')));
    btn.disabled = true;
    const origLabel = btn.textContent;
    btn.textContent = @json(__('⏳ 生成中...'));
    try {
        const res = await fetch(AI_VISUAL_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: JSON.stringify({ kind, instruction })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            alert(data.message || @json(__('AI 生成に失敗しました')));
            return;
        }
        if (kind === 'chart' && data.spec) {
            document.getElementById('cb-type').value = data.spec.type || 'bar';
            document.getElementById('cb-title').value = data.spec.title || '';
            document.getElementById('cb-unit').value = data.spec.unit || '';
            const ds = (data.spec.datasets && data.spec.datasets[0]) || { label: @json(__('データ')), data: [] };
            document.getElementById('cb-series').value = ds.label || @json(__('データ'));
            cbRows = (data.spec.labels || []).map((lb, idx) => ({ label: String(lb), value: Number(ds.data?.[idx]) || 0 }));
            cbRenderRows();
            cbUpdatePreview();
        } else if (kind === 'table' && data.markdown) {
            insertAtCursor('\n' + data.markdown + '\n\n');
            closeTableBuilder();
            if (currentEditorMode === 'split') refreshLivePreview();
        }
    } catch (e) {
        alert(@json(__('通信エラーが発生しました')));
    } finally {
        btn.disabled = false;
        btn.textContent = origLabel;
    }
}

// ===== Shared Canvas Chart Renderer (for admin preview & Chart Builder) =====
function drawYapChart(canvas, legendEl, spec, W = 520, H = 270) {
    const PALETTE = ['#1db954', '#0ea5e9', '#f59e0b', '#ec4899', '#8b5cf6', '#14b8a6', '#ef4444', '#84cc16'];
    const ctx = canvas.getContext('2d');
    canvas.width = W;
    canvas.height = H;
    ctx.clearRect(0, 0, W, H);
    ctx.font = '12px "Segoe UI", "Hiragino Sans", sans-serif';
    const unit = spec.unit || '';
    if (!spec.labels || !spec.labels.length || !spec.datasets || !spec.datasets.length) return;

    if (spec.type === 'pie' || spec.type === 'doughnut') {
        const vals = spec.datasets[0].data.map(v => Math.max(0, Number(v) || 0));
        const sum = vals.reduce((a, b) => a + b, 0) || 1;
        const cx = W / 2, cy = H / 2, r = Math.min(W, H) * 0.39;
        let start = -Math.PI / 2;
        vals.forEach((v, i) => {
            const ang = (v / sum) * Math.PI * 2;
            ctx.beginPath(); ctx.moveTo(cx, cy); ctx.arc(cx, cy, r, start, start + ang); ctx.closePath();
            ctx.fillStyle = PALETTE[i % PALETTE.length]; ctx.fill();
            ctx.strokeStyle = '#ffffff'; ctx.lineWidth = 2; ctx.stroke();
            const mid = start + ang / 2;
            const pct = Math.round((v / sum) * 100);
            if (pct >= 5) {
                ctx.fillStyle = '#ffffff'; ctx.font = 'bold 11px sans-serif'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
                ctx.fillText(pct + '%', cx + Math.cos(mid) * (r * 0.68), cy + Math.sin(mid) * (r * 0.68));
            }
            start += ang;
        });
        if (spec.type === 'doughnut') {
            ctx.beginPath(); ctx.arc(cx, cy, r * 0.52, 0, Math.PI * 2); ctx.fillStyle = '#ffffff'; ctx.fill();
        }
        if (legendEl) {
            legendEl.innerHTML = spec.labels.map((lb, i) =>
                `<span style="display:inline-flex;align-items:center;gap:4px;"><span style="width:10px;height:10px;border-radius:2px;background:${PALETTE[i % PALETTE.length]};display:inline-block;"></span>${escapeHtml(lb)}: ${vals[i] ?? 0}${escapeHtml(unit)}</span>`
            ).join('');
        }
        return;
    }

    const padL = 52, padR = 18, padT = 22, padB = 38;
    const cw = W - padL - padR, ch = H - padT - padB;
    const allVals = spec.datasets.flatMap(d => d.data.map(v => Number(v) || 0));
    const maxVal = Math.max(1, ...allVals) * 1.15;
    ctx.strokeStyle = '#d1e7d8'; ctx.fillStyle = '#526f5c'; ctx.textAlign = 'right'; ctx.textBaseline = 'middle';
    for (let g = 0; g <= 4; g++) {
        const y = padT + ch - (ch * g / 4);
        ctx.beginPath(); ctx.moveTo(padL, y); ctx.lineTo(W - padR, y); ctx.stroke();
        ctx.fillText((Math.round((maxVal * g / 4) * 10) / 10) + unit, padL - 6, y);
    }
    const step = cw / Math.max(1, spec.labels.length);
    if (spec.type === 'bar') {
        const barW = Math.max(12, step * 0.58);
        spec.datasets[0].data.forEach((rawV, li) => {
            const v = Number(rawV) || 0;
            const bh = (v / maxVal) * ch;
            const bx = padL + li * step + (step - barW) / 2;
            const by = padT + ch - bh;
            ctx.fillStyle = PALETTE[li % PALETTE.length];
            ctx.fillRect(bx, by, barW, bh);
            ctx.fillStyle = '#1c2e22'; ctx.textAlign = 'center'; ctx.font = 'bold 11px sans-serif';
            ctx.fillText(v + unit, bx + barW / 2, by - 8);
        });
    } else {
        ctx.strokeStyle = PALETTE[0]; ctx.lineWidth = 3; ctx.beginPath();
        const pts = [];
        spec.datasets[0].data.forEach((rawV, li) => {
            const v = Number(rawV) || 0;
            const px = padL + li * step + step / 2;
            const py = padT + ch - (v / maxVal) * ch;
            pts.push([px, py, v]);
            if (li === 0) ctx.moveTo(px, py); else ctx.lineTo(px, py);
        });
        ctx.stroke();
        pts.forEach(([px, py, v]) => {
            ctx.beginPath(); ctx.arc(px, py, 5, 0, Math.PI * 2); ctx.fillStyle = '#fff'; ctx.fill();
            ctx.strokeStyle = PALETTE[0]; ctx.lineWidth = 2.5; ctx.stroke();
            ctx.fillStyle = '#1c2e22'; ctx.textAlign = 'center'; ctx.font = 'bold 11px sans-serif';
            ctx.fillText(v + unit, px, py - 12);
        });
    }
    ctx.fillStyle = '#1c2e22'; ctx.textAlign = 'center'; ctx.textBaseline = 'top'; ctx.font = '11px sans-serif';
    spec.labels.forEach((lb, li) => ctx.fillText(String(lb).slice(0, 10), padL + li * step + step / 2, padT + ch + 8));
    if (legendEl) {
        legendEl.innerHTML = `<span style="display:inline-flex;align-items:center;gap:4px;"><span style="width:10px;height:10px;border-radius:2px;background:${PALETTE[0]};display:inline-block;"></span>${escapeHtml(spec.datasets[0].label || '')}</span>`;
    }
}

function renderPreviewCharts(container) {
    container.querySelectorAll('[data-yap-chart]').forEach(box => {
        try {
            const spec = JSON.parse(box.getAttribute('data-yap-chart'));
            const c = box.querySelector('canvas');
            const lg = box.querySelector('.yap-chart-legend');
            if (c) drawYapChart(c, lg, spec, 560, 280);
        } catch (_) {}
    });
}

// ===== Visual Table Builder =====
let tbData = [
    [@json(__('機種名')), @json(__('発売年')), 'CPU', @json(__('特徴'))],
    ['Starter', @json(__('¥1,980/月')), @json(__('11か国語翻訳')), @json(__('小規模サイト・店舗向け'))],
    ['Standard', @json(__('¥4,980/月')), @json(__('AI執筆＋予約機能')), @json(__('企業サイト・サロン向け'))]
];
function openTableBuilder() {
    document.getElementById('table-builder-modal').style.display = 'flex';
    tbRender();
}
function closeTableBuilder() {
    document.getElementById('table-builder-modal').style.display = 'none';
}
function tbRender() {
    const wrap = document.getElementById('tb-grid-wrap');
    let html = '<table style="width:100%;border-collapse:collapse;">';
    tbData.forEach((row, r) => {
        html += '<tr>';
        row.forEach((val, c) => {
            const bg = r === 0 ? 'var(--a-panel-2)' : 'var(--a-bg)';
            const fw = r === 0 ? '700' : '400';
            html += `<td style="padding:4px;border:1px solid var(--a-border);background:${bg};">`
                  + `<input type="text" value="${escapeHtml(val)}" oninput="tbData[${r}][${c}]=this.value" style="width:100%;padding:5px 7px;border:none;background:transparent;color:var(--a-text);font-weight:${fw};font-size:0.84rem;">`
                  + `</td>`;
        });
        html += '</tr>';
    });
    html += '</table>';
    wrap.innerHTML = html;
}
function tbAddRow() { tbData.push(new Array(tbData[0].length).fill('')); tbRender(); }
function tbAddCol() { tbData.forEach((r, i) => r.push(i === 0 ? @json(__('新項目')) : '')); tbRender(); }
function tbRemoveRow() { if (tbData.length > 2) { tbData.pop(); tbRender(); } }
function tbRemoveCol() { if (tbData[0].length > 2) { tbData.forEach(r => r.pop()); tbRender(); } }
function tbImportPaste() {
    const raw = document.getElementById('tb-paste').value.trim();
    if (!raw) return;
    const lines = raw.split(/\r?\n/).filter(l => l.trim() !== '');
    const sep = raw.includes('\t') ? '\t' : ',';
    const parsed = lines.map(l => l.split(sep).map(s => s.trim()));
    const maxCols = Math.max(...parsed.map(r => r.length));
    tbData = parsed.map(r => { while (r.length < maxCols) r.push(''); return r; });
    tbRender();
}
function tbInsertToEditor() {
    const esc = s => String(s || '').replace(/\|/g, '｜').replace(/\n/g, ' ');
    const header = '| ' + tbData[0].map(esc).join(' | ') + ' |';
    const sep = '| ' + tbData[0].map(() => '---').join(' | ') + ' |';
    const body = tbData.slice(1).map(r => '| ' + r.map(esc).join(' | ') + ' |').join('\n');
    insertAtCursor('\n' + header + '\n' + sep + '\n' + body + '\n\n');
    closeTableBuilder();
    if (currentEditorMode === 'split') refreshLivePreview();
}

// ===== Visual Chart Builder =====
let cbRows = [
    { label: 'Q1', value: 120 },
    { label: 'Q2', value: 185 },
    { label: 'Q3', value: 240 },
    { label: 'Q4', value: 310 }
];
function openChartBuilder() {
    document.getElementById('chart-builder-modal').style.display = 'flex';
    cbRenderRows();
    cbUpdatePreview();
}
function closeChartBuilder() {
    document.getElementById('chart-builder-modal').style.display = 'none';
}
function cbRenderRows() {
    const box = document.getElementById('cb-rows');
    box.innerHTML = cbRows.map((r, i) => `
        <div style="display:grid;grid-template-columns:1fr 86px auto;gap:5px;align-items:center;">
            <input type="text" class="input" style="padding:5px 7px;font-size:0.8rem;" value="${escapeHtml(r.label)}" oninput="cbRows[${i}].label=this.value;cbUpdatePreview();">
            <input type="number" step="any" class="input" style="padding:5px 7px;font-size:0.8rem;" value="${r.value}" oninput="cbRows[${i}].value=Number(this.value)||0;cbUpdatePreview();">
            <button type="button" class="btn btn-danger btn-sm" onclick="if(cbRows.length>1){cbRows.splice(${i},1);cbRenderRows();cbUpdatePreview();}">×</button>
        </div>
    `).join('');
}
function cbAddRow() { cbRows.push({ label: @json(__('項目')) + (cbRows.length + 1), value: 50 }); cbRenderRows(); cbUpdatePreview(); }
function cbBuildSpec() {
    return {
        type: document.getElementById('cb-type').value,
        title: document.getElementById('cb-title').value.trim(),
        unit: document.getElementById('cb-unit').value.trim(),
        labels: cbRows.map(r => r.label || '-'),
        datasets: [{
            label: document.getElementById('cb-series').value.trim() || @json(__('データ')),
            data: cbRows.map(r => Number(r.value) || 0)
        }]
    };
}
function cbUpdatePreview() {
    const spec = cbBuildSpec();
    document.getElementById('cb-preview-title').textContent = spec.title;
    drawYapChart(document.getElementById('cb-preview-canvas'), document.getElementById('cb-preview-legend'), spec, 520, 270);
}
function cbInsertToEditor() {
    const spec = cbBuildSpec();
    const block = '\n```chart\n' + JSON.stringify(spec) + '\n```\n\n';
    insertAtCursor(block);
    closeChartBuilder();
    if (currentEditorMode === 'split') refreshLivePreview();
}

// ===== Gemini Article Assistant =====
const AI_ASSIST_URL = '{{ route("admin.ai.assist_post") }}';
const AI_PROMPT_URL = '{{ route("admin.ai.build_prompt") }}';
const AI_PRICING = @json($aiSummary['pricing'] ?? ['input_per_1m' => 0.30, 'output_per_1m' => 2.50]);
const AI_CURRENCY = @json($aiSummary['currency'] ?? ['code' => 'USD', 'symbol' => '$', 'rate' => 1.0, 'decimals' => 4, 'is_usd' => true]);
let aiPreviousContent = null;
let aiSuggestedMarkdown = null;

function updateAiCostEstimate() {
    const title = document.getElementById('post_title')?.value || '';
    const body = document.getElementById('content_md')?.value || '';
    const charCount = title.length + body.length;
    const estInTokens = Math.round(charCount * 1.2) + 320;
    const fmtCost = (outTokens) => {
        const usd = (estInTokens / 1e6) * AI_PRICING.input_per_1m + (outTokens / 1e6) * AI_PRICING.output_per_1m;
        const val = usd * (AI_CURRENCY.rate || 1);
        return (AI_CURRENCY.symbol || '$') + val.toFixed(AI_CURRENCY.decimals ?? 2);
    };
    const el = document.getElementById('ai-cost-estimate');
    if (el) {
        el.innerHTML = `💰 {{ __('今回の予測料金目安') }} (${AI_CURRENCY.code} / ~${estInTokens.toLocaleString()} {{ __('入力トークン') }}): `
            + `<strong>{{ __('チェック') }} ${fmtCost(1400)}</strong> / `
            + `<strong>{{ __('肉付け') }} ${fmtCost(2400)}</strong> / `
            + `<strong>{{ __('タグ提案') }} ${fmtCost(450)}</strong>`
            + ` <span style="color:var(--a-muted);">({{ __('※無料枠なら 0') }})</span>`;
    }
}
['post_title', 'content_md'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', updateAiCostEstimate);
});
updateAiCostEstimate();

function setAiStatus(msg, isError = false) {
    const box = document.getElementById('ai-status-box');
    box.style.display = 'block';
    box.style.borderColor = isError ? '#ef4444' : '#38bdf8';
    box.innerHTML = msg;
}

function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function applyAiMarkdown(md) {
    const ta = document.getElementById('content_md');
    aiPreviousContent = ta.value;
    ta.value = md;
    document.getElementById('ai-undo-btn').style.display = 'inline-flex';
    scheduleAutosave();
    setAiStatus(@json(__('✅ Gemini の提案を本文へ反映しました（気に入らなければ「↩️ AI 適用前に戻す」で元に戻せます）。')));
}

function undoAiApply() {
    if (aiPreviousContent === null) return;
    document.getElementById('content_md').value = aiPreviousContent;
    aiPreviousContent = null;
    document.getElementById('ai-undo-btn').style.display = 'none';
    scheduleAutosave();
    setAiStatus(@json(__('↩️ AI 適用前の本文に戻しました。')));
}

async function copyGeminiPrompt(action) {
    const title = document.getElementById('post_title').value;
    const content_md = document.getElementById('content_md').value;
    const tone = document.getElementById('ai-tone').value;
    if (!content_md.trim()) {
        setAiStatus(@json(__('先に本文（箇条書きメモでもOK）を入力してください。')), true);
        return;
    }
    try {
        const res = await fetch(AI_PROMPT_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: JSON.stringify({ action, title, content_md, tone })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            setAiStatus(@json(__('❌ プロンプト作成に失敗しました。')), true);
            return;
        }
        await navigator.clipboard.writeText(data.prompt);
        setAiStatus(@json(__('📋 プロンプトをクリップボードにコピーしました！Web版 Gemini 等に貼り付けてお使いください。')));
    } catch (e) {
        setAiStatus(@json(__('❌ クリップボードへのコピーに失敗しました。')), true);
    }
}

async function runGeminiAssist(action) {
    const title = document.getElementById('post_title').value;
    const content_md = document.getElementById('content_md').value;
    const tone = document.getElementById('ai-tone').value;
    if (content_md.trim().length < 5) {
        setAiStatus(@json(__('先に本文（5文字以上のメモや下書き）を入力してください。')), true);
        return;
    }

    const labelMap = {
        review: @json(__('記事をチェック・校正')),
        expand: @json(__('記事をボリュームアップ')),
        metadata: @json(__('タイトル・抜粋・タグを生成'))
    };
    setAiStatus(`⏳ Gemini で「${labelMap[action]}」を実行中です（10〜20秒ほどかかる場合があります）...`);
    const resultBox = document.getElementById('ai-result-box');
    resultBox.style.display = 'none';

    try {
        const res = await fetch(AI_ASSIST_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: JSON.stringify({ action, title, content_md, tone })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            setAiStatus('❌ ' + escapeHtml(data.message || @json(__('エラーが発生しました'))), true);
            return;
        }

        let usageNote = '';
        if (data.usage) {
            usageNote = ` ｜ 今回消費: 入力 ${data.usage.input_tokens.toLocaleString()} / 出力 ${data.usage.output_tokens.toLocaleString()} トークン（目安 <strong>約 ${Number(data.usage.jpy).toFixed(2)} 円</strong>）`;
        }
        if (data.monthly) {
            const mt = document.getElementById('ai-monthly-total');
            if (mt) {
                mt.innerHTML = `今月累計: <strong style="color:var(--a-accent);">約 ${Number(data.monthly.jpy).toFixed(2)} 円</strong>（${data.monthly.calls}回）`;
            }
        }
        setAiStatus(`✅ Gemini (${escapeHtml(data.model)}) から提案が届きました。${usageNote}`);
        resultBox.style.display = 'block';

        if (action === 'expand') {
            aiSuggestedMarkdown = data.markdown || '';
            resultBox.innerHTML = `
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px;flex-wrap:wrap;">
                    <strong>🚀 ボリュームアップ提案（Markdown）</strong>
                    <button type="button" class="btn btn-primary btn-sm" onclick="applyAiMarkdown(aiSuggestedMarkdown)">この内容で本文を置き換える</button>
                </div>
                <pre style="white-space:pre-wrap;font-size:0.82rem;max-height:360px;overflow:auto;color:var(--a-text);font-family:ui-monospace,monospace;">${escapeHtml(aiSuggestedMarkdown)}</pre>
            `;
        } else if (action === 'review') {
            aiSuggestedMarkdown = data.suggested_markdown || null;
            const applyBtn = aiSuggestedMarkdown
                ? `<button type="button" class="btn btn-primary btn-sm" onclick="applyAiMarkdown(aiSuggestedMarkdown)">修正案を本文へ適用</button>`
                : '';
            resultBox.innerHTML = `
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px;flex-wrap:wrap;">
                    <strong>🔍 チェック・校正結果</strong>
                    ${applyBtn}
                </div>
                <div style="white-space:pre-wrap;font-size:0.85rem;max-height:380px;overflow:auto;line-height:1.65;">${escapeHtml(data.feedback || '')}</div>
            `;
        } else if (action === 'metadata') {
            window._aiMeta = data.metadata || {};
            const m = window._aiMeta;
            const titlesHtml = (m.title_suggestions || []).map((t, i) => `
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:6px 0;border-bottom:1px dashed var(--a-border);">
                    <span>${i + 1}. ${escapeHtml(t)}</span>
                    <button type="button" class="btn btn-ghost btn-sm" onclick="applyMetaTitle(${i})">採用</button>
                </div>
            `).join('');
            resultBox.innerHTML = `
                <div style="display:grid;gap:12px;font-size:0.86rem;">
                    <div>
                        <strong>タイトル案</strong>
                        ${titlesHtml || '<div style="color:var(--a-muted);">候補なし</div>'}
                    </div>
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                            <strong>抜粋（一覧カード用）</strong>
                            <button type="button" class="btn btn-ghost btn-sm" onclick="applyMetaField('excerpt')">抜粋に反映</button>
                        </div>
                        <div style="color:var(--a-muted);">${escapeHtml(m.excerpt || '')}</div>
                    </div>
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                            <strong>おすすめタグ</strong>
                            <button type="button" class="btn btn-ghost btn-sm" onclick="applyMetaField('tags')">新規タグ欄に反映</button>
                        </div>
                        <div>${(m.tags || []).map(t => `<span class="badge badge-ok" style="margin-right:4px;">#${escapeHtml(t)}</span>`).join('')}</div>
                    </div>
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                            <strong>SEO Meta Description</strong>
                            <button type="button" class="btn btn-ghost btn-sm" onclick="applyMetaField('meta_description')">SEO欄に反映</button>
                        </div>
                        <div style="color:var(--a-muted);">${escapeHtml(m.meta_description || '')}</div>
                    </div>
                </div>
            `;
        }
    } catch (e) {
        setAiStatus(@json(__('❌ 通信エラーが発生しました。')), true);
    }
}

function applyMetaTitle(idx) {
    const t = window._aiMeta?.title_suggestions?.[idx];
    if (!t) return;
    document.getElementById('post_title').value = t;
    scheduleAutosave();
    setAiStatus(@json(__('✅ タイトル案を反映しました。')));
}

function applyMetaField(field) {
    const m = window._aiMeta || {};
    if (field === 'excerpt') {
        document.getElementById('post_excerpt').value = m.excerpt || '';
        scheduleAutosave();
    } else if (field === 'tags') {
        const el = document.getElementById('new_tags_input');
        if (el) el.value = (m.tags || []).join(', ');
    } else if (field === 'meta_description') {
        const el = document.getElementById('meta_description');
        if (el) el.value = m.meta_description || '';
    }
    setAiStatus(@json(__('✅ メタ情報を反映しました。')));
}

// ===== Nano Banana Image Generator =====
const AI_GEN_IMG_URL = '{{ route("admin.ai.generate_image") }}';
let nbLastMedia = null;

function openNanoBananaModal() {
    document.getElementById('nanobanana-modal').style.display = 'flex';
    const promptEl = document.getElementById('nb-prompt');
    if (!promptEl.value.trim()) {
        fillPromptFromArticle();
    }
}
function closeNanoBananaModal() {
    document.getElementById('nanobanana-modal').style.display = 'none';
}
function fillPromptFromArticle() {
    const title = document.getElementById('post_title')?.value?.trim() || '';
    const promptEl = document.getElementById('nb-prompt');
    if (title) {
        promptEl.value = `記事「${title}」のアイキャッチ画像。清潔感のあるモダンなエディトリアルデザイン。`;
    } else {
        promptEl.value = @json(__('明るく洗練されたモダンなワークスペースとノートPC、清潔感のあるエディトリアル写真'));
    }
}
async function runNanoBanana() {
    const prompt = document.getElementById('nb-prompt').value.trim();
    if (prompt.length < 3) {
        document.getElementById('nb-status').textContent = @json(__('プロンプトを入力してください。'));
        return;
    }
    const btn = document.getElementById('nb-generate-btn');
    const st = document.getElementById('nb-status');
    btn.disabled = true;
    st.textContent = @json(__('⏳ Nano Banana で画像を生成中（15〜30秒ほどかかります）...'));
    document.getElementById('nb-result').style.display = 'none';

    try {
        const res = await fetch(AI_GEN_IMG_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
            body: JSON.stringify({
                prompt,
                aspect_ratio: document.getElementById('nb-ratio').value,
                style: document.getElementById('nb-style').value,
                apply_watermark: document.getElementById('nb-watermark').checked ? 1 : 0
            })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            st.textContent = '❌ ' + (data.message || @json(__('生成に失敗しました')));
            return;
        }
        nbLastMedia = data.media;
        document.getElementById('nb-preview-img').src = data.media.url;
        document.getElementById('nb-result').style.display = 'block';
        const costTxt = data.usage ? `（目安 約${Number(data.usage.jpy).toFixed(1)}円）` : '';
        st.textContent = `✅ 生成完了！${data.media.width}×${data.media.height} / ${data.media.size_kb}KB ${costTxt}`;
        if (data.monthly) {
            const mt = document.getElementById('ai-monthly-total');
            if (mt) mt.innerHTML = `今月累計: <strong style="color:var(--a-accent);">約 ${Number(data.monthly.jpy).toFixed(2)} 円</strong>（${data.monthly.calls}回）`;
        }
    } catch (e) {
        st.textContent = @json(__('❌ 通信エラーが発生しました。'));
    } finally {
        btn.disabled = false;
    }
}
function useNbImage(target) {
    if (!nbLastMedia) return;
    if (target === 'featured') {
        document.getElementById('featured_image').value = nbLastMedia.url;
        showUploadFeedback(`✅ Nano Banana 画像をアイキャッチに設定しました: <code>${nbLastMedia.url}</code>`);
    } else {
        insertAtCursor(`\n![${(nbLastMedia.alt || 'Nano Banana').replace(/[\[\]]/g, '')}](${nbLastMedia.url})\n`);
        showUploadFeedback(`✅ Nano Banana 画像を本文へ挿入しました: <code>${nbLastMedia.url}</code>`);
    }
    closeNanoBananaModal();
}
function editNbImage() {
    if (!nbLastMedia) return;
    const url = nbLastMedia.url;
    closeNanoBananaModal();
    openImageEditor(url);
}

// ===== Lightweight HTML5 Canvas Image Editor =====
const ieCanvas = document.getElementById('ie-canvas');
const ieCtx = ieCanvas.getContext('2d');
let ieHistory = [];
let ieMode = 'crop';
let ieDragging = false;
let ieStartX = 0, ieStartY = 0;
let ieSnapshot = null;

function openImageEditor(initialUrl = null) {
    document.getElementById('img-editor-modal').style.display = 'flex';
    if (initialUrl) {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => ieLoadImage(img);
        img.src = initialUrl;
    }
}
function closeImageEditor() {
    document.getElementById('img-editor-modal').style.display = 'none';
}
function ieSetMode(mode) {
    ieMode = mode;
    ['crop', 'rect', 'arrow'].forEach(m => {
        const b = document.getElementById('ie-mode-' + m);
        if (b) b.className = m === mode ? 'btn btn-blue btn-sm' : 'btn btn-ghost btn-sm';
    });
}
function iePushHistory() {
    if (ieCanvas.width === 0) return;
    ieHistory.push(ieCanvas.toDataURL('image/png'));
    if (ieHistory.length > 12) ieHistory.shift();
}
function ieUpdateDim() {
    document.getElementById('ie-dim').textContent = ieCanvas.width > 0 ? `${ieCanvas.width} × ${ieCanvas.height} px` : '';
}
function ieLoadImage(img) {
    const maxDim = 1800;
    let w = img.naturalWidth || img.width;
    let h = img.naturalHeight || img.height;
    if (w > maxDim || h > maxDim) {
        const s = maxDim / Math.max(w, h);
        w = Math.round(w * s);
        h = Math.round(h * s);
    }
    ieCanvas.width = w;
    ieCanvas.height = h;
    ieCtx.clearRect(0, 0, w, h);
    ieCtx.drawImage(img, 0, 0, w, h);
    ieCanvas.style.display = 'block';
    document.getElementById('ie-placeholder').style.display = 'none';
    ieHistory = [];
    iePushHistory();
    ieUpdateDim();
}
function ieUndo() {
    if (ieHistory.length <= 1) return;
    ieHistory.pop();
    const prev = ieHistory[ieHistory.length - 1];
    const img = new Image();
    img.onload = () => {
        ieCanvas.width = img.width;
        ieCanvas.height = img.height;
        ieCtx.drawImage(img, 0, 0);
        ieUpdateDim();
    };
    img.src = prev;
}
function ieRotate(deg) {
    if (ieCanvas.width === 0) return;
    const tmp = document.createElement('canvas');
    tmp.width = ieCanvas.height;
    tmp.height = ieCanvas.width;
    const tctx = tmp.getContext('2d');
    tctx.translate(tmp.width / 2, tmp.height / 2);
    tctx.rotate((deg * Math.PI) / 180);
    tctx.drawImage(ieCanvas, -ieCanvas.width / 2, -ieCanvas.height / 2);
    ieCanvas.width = tmp.width;
    ieCanvas.height = tmp.height;
    ieCtx.drawImage(tmp, 0, 0);
    iePushHistory();
    ieUpdateDim();
}
function ieCanvasCoords(e) {
    const rect = ieCanvas.getBoundingClientRect();
    return {
        x: Math.round((e.clientX - rect.left) * (ieCanvas.width / rect.width)),
        y: Math.round((e.clientY - rect.top) * (ieCanvas.height / rect.height))
    };
}
function ieDrawArrow(ctx, x1, y1, x2, y2, lw) {
    const head = Math.max(16, lw * 4);
    const angle = Math.atan2(y2 - y1, x2 - x1);
    ctx.strokeStyle = '#ef4444';
    ctx.fillStyle = '#ef4444';
    ctx.lineWidth = lw;
    ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.moveTo(x1, y1);
    ctx.lineTo(x2, y2);
    ctx.stroke();
    ctx.beginPath();
    ctx.moveTo(x2, y2);
    ctx.lineTo(x2 - head * Math.cos(angle - Math.PI / 6), y2 - head * Math.sin(angle - Math.PI / 6));
    ctx.lineTo(x2 - head * Math.cos(angle + Math.PI / 6), y2 - head * Math.sin(angle + Math.PI / 6));
    ctx.closePath();
    ctx.fill();
}
ieCanvas.addEventListener('mousedown', (e) => {
    if (ieCanvas.width === 0) return;
    const p = ieCanvasCoords(e);
    ieDragging = true;
    ieStartX = p.x;
    ieStartY = p.y;
    ieSnapshot = ieCtx.getImageData(0, 0, ieCanvas.width, ieCanvas.height);
});
ieCanvas.addEventListener('mousemove', (e) => {
    if (!ieDragging || !ieSnapshot) return;
    const p = ieCanvasCoords(e);
    ieCtx.putImageData(ieSnapshot, 0, 0);
    const lw = Math.max(4, Math.round(ieCanvas.width / 220));
    if (ieMode === 'crop') {
        ieCtx.strokeStyle = '#22c55e';
        ieCtx.lineWidth = lw;
        ieCtx.setLineDash([lw * 2, lw * 2]);
        ieCtx.strokeRect(ieStartX, ieStartY, p.x - ieStartX, p.y - ieStartY);
        ieCtx.setLineDash([]);
    } else if (ieMode === 'rect') {
        ieCtx.strokeStyle = '#ef4444';
        ieCtx.lineWidth = lw;
        ieCtx.strokeRect(ieStartX, ieStartY, p.x - ieStartX, p.y - ieStartY);
    } else if (ieMode === 'arrow') {
        ieDrawArrow(ieCtx, ieStartX, ieStartY, p.x, p.y, lw);
    }
});
window.addEventListener('mouseup', (e) => {
    if (!ieDragging || !ieSnapshot) return;
    ieDragging = false;
    const p = ieCanvasCoords(e);
    const dx = Math.abs(p.x - ieStartX), dy = Math.abs(p.y - ieStartY);
    if (dx < 8 && dy < 8) {
        ieCtx.putImageData(ieSnapshot, 0, 0);
        ieSnapshot = null;
        return;
    }
    if (ieMode === 'crop') {
        ieCtx.putImageData(ieSnapshot, 0, 0);
        const cx = Math.max(0, Math.min(ieStartX, p.x));
        const cy = Math.max(0, Math.min(ieStartY, p.y));
        const cw = Math.min(ieCanvas.width - cx, dx);
        const ch = Math.min(ieCanvas.height - cy, dy);
        if (cw >= 20 && ch >= 20) {
            const cropped = ieCtx.getImageData(cx, cy, cw, ch);
            ieCanvas.width = cw;
            ieCanvas.height = ch;
            ieCtx.putImageData(cropped, 0, 0);
            iePushHistory();
            ieUpdateDim();
        }
    } else {
        iePushHistory();
    }
    ieSnapshot = null;
});
document.getElementById('ie-file-input').addEventListener('change', (e) => {
    const f = e.target.files?.[0];
    if (!f) return;
    const img = new Image();
    img.onload = () => ieLoadImage(img);
    img.src = URL.createObjectURL(f);
    e.target.value = '';
});
document.getElementById('img-editor-modal').addEventListener('paste', (e) => {
    const items = e.clipboardData?.items;
    if (!items) return;
    for (const item of items) {
        if (item.type && item.type.startsWith('image/')) {
            const f = item.getAsFile();
            if (f) {
                const img = new Image();
                img.onload = () => ieLoadImage(img);
                img.src = URL.createObjectURL(f);
                break;
            }
        }
    }
});
function ieSaveAndUpload(asFeatured) {
    if (ieCanvas.width === 0) return;
    ieCanvas.toBlob(async (blob) => {
        if (!blob) return;
        const file = new File([blob], 'edited-' + Date.now() + '.png', { type: 'image/png' });
        closeImageEditor();
        await uploadImageFile(file, asFeatured);
    }, 'image/png');
}

@if($post->exists)
async function runBatchTranslate() {
    const langs = Array.from(document.querySelectorAll('.tr-lang-chk:checked')).map(c => c.value);
    const prog = document.getElementById('tr-progress');
    const btn = document.getElementById('tr-run-btn');
    if (langs.length === 0) {
        prog.style.display = 'block';
        prog.textContent = @json(__('翻訳したい言語にチェックを入れてください。'));
        return;
    }

    btn.disabled = true;
    prog.style.display = 'block';
    let okCount = 0;
    let totalJpy = 0;

    for (let i = 0; i < langs.length; i++) {
        const lang = langs[i];
        prog.textContent = `⏳ 翻訳中 (${i + 1} / ${langs.length}): ${lang} ...`;
        const stEl = document.getElementById('tr-status-' + lang);
        if (stEl) stEl.innerHTML = '<span class="badge badge-warn">翻訳中...</span>';

        try {
            const res = await fetch('{{ route("admin.posts.translate", $post) }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: JSON.stringify({ lang })
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                okCount++;
                if (data.usage?.jpy) totalJpy += Number(data.usage.jpy);
                if (stEl) {
                    stEl.innerHTML = `<span class="badge badge-ok">翻訳済み</span> <a href="${data.public_url}" target="_blank" style="margin-left:4px;">開く ↗</a>`;
                }
            } else {
                if (stEl) stEl.innerHTML = `<span class="badge badge-danger">失敗</span>`;
            }
        } catch (e) {
            if (stEl) stEl.innerHTML = `<span class="badge badge-danger">通信エラー</span>`;
        }
    }

    prog.textContent = `✅ 完了！ ${okCount} / ${langs.length} 言語の翻訳を保存しました（合計目安: 約 ${totalJpy.toFixed(2)} 円）。`;
    btn.disabled = false;
}
@endif
</script>
@endpush
