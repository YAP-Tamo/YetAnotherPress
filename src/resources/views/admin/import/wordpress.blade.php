@extends('layouts.admin')

@section('title', __('ブログ移行インポート (WP / MT)'))
@section('heading', __('ブログ移行インポーター（WordPress WXR / Movable Type 形式両対応）'))

@section('content')
<div class="card">
    <h2>{{ __('WordPress（.xml）または Movable Type 形式（.txt）から一括移行') }}</h2>
    <p style="font-size:0.84rem;color:var(--a-muted);margin-bottom:14px;">
        <strong>WordPress</strong>{{ __('（ツール → エクスポートの') }} <code>.xml</code>{{ __('）および') }} <strong>{{ __('Movable Type 形式') }}</strong>{{ __('（Movable Type / はてなブログ / ライブドアブログ / FC2 ブログ / Seesaa ブログ等の') }} <code>.txt</code>{{ __('）を自動判別して一括取り込みします（Shift_JIS / EUC-JP / UTF-8 自動変換対応）。') }}
    </p>

    <form action="{{ route('admin.import_wp.handle') }}" method="post" enctype="multipart/form-data">
        @csrf
        <div class="grid-3">
            <div class="field">
                <label>{{ __('エクスポートファイル（.xml / .txt・最大 32MB）*') }}</label>
                <input type="file" name="wxr_file" accept=".xml,.wxr,.txt,.mt,text/xml,application/xml,text/plain" required class="input">
            </div>
            <div class="field">
                <label>{{ __('同じスラッグの記事がある場合') }}</label>
                <select name="duplicate_mode">
                    <option value="skip">{{ __('スキップ（既存記事を保護・おすすめ）') }}</option>
                    <option value="overwrite">{{ __('上書き更新する') }}</option>
                </select>
            </div>
            <div class="field">
                <label>{{ __('移行元記事の言語（原文言語）') }}</label>
                <select name="source_lang">
                    @foreach($languages as $lc => $li)
                        <option value="{{ $lc }}" @selected($lc === 'ja')>{{ $li['flag'] }} {{ $li['native'] }} ({{ $lc }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="display:flex;gap:18px;flex-wrap:wrap;margin-bottom:16px;padding:12px 14px;border-radius:8px;background:var(--a-bg);border:1px solid var(--a-border);font-size:0.86rem;">
            <label style="display:inline-flex;align-items:center;gap:6px;margin:0;color:var(--a-text);cursor:pointer;">
                <input type="checkbox" name="import_comments" value="1" checked> {{ __('コメントも引き継ぐ（スパム除外）') }}
            </label>
            <label style="display:inline-flex;align-items:center;gap:6px;margin:0;color:var(--a-text);cursor:pointer;">
                <input type="checkbox" name="create_redirects" value="1" checked> {{ __('旧 URL → 新 URL の 301 リダイレクトを自動登録（SEO 維持）') }}
            </label>
            <label style="display:inline-flex;align-items:center;gap:6px;margin:0;color:var(--a-text);cursor:pointer;">
                <input type="checkbox" name="download_images" value="1"> {{ __('記事内画像＆アイキャッチを自動ダウンロード＆URL 書き換え') }}
            </label>
            <label style="display:inline-flex;align-items:center;gap:6px;margin:0;color:var(--a-muted);cursor:pointer;">
                <input type="checkbox" name="apply_watermark" value="1"> {{ __('取り込み画像に透かしを入れる') }}
            </label>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <button type="submit" name="mode" value="dry_run" class="btn btn-blue">{{ __('🔍 ドライラン（件数＆変換プレビューのみ）') }}</button>
            <button type="submit" name="mode" value="import" class="btn btn-primary" onclick="return confirm({{ json_encode(__('WordPress データの本インポートを実行しますか？')) }});">{{ __('🚀 本移行を実行する') }}</button>
        </div>
    </form>
</div>

@if(session('wp_analysis'))
    @php $a = session('wp_analysis'); @endphp
    <div class="card" style="border-color:var(--a-blue);">
        <h2>{{ __('🔍 ドライラン解析結果（まだ DB には書き込まれていません）') }}</h2>
        <div class="grid-4" style="margin-bottom:14px;">
            <div style="background:var(--a-bg);padding:12px;border-radius:8px;border:1px solid var(--a-border);">
                <div style="font-size:0.76rem;color:var(--a-muted);">{{ __('記事 / 固定ページ') }}</div>
                <div style="font-size:1.3rem;font-weight:800;color:var(--a-accent);">{{ $a['posts'] }} / {{ $a['pages'] }}</div>
            </div>
            <div style="background:var(--a-bg);padding:12px;border-radius:8px;border:1px solid var(--a-border);">
                <div style="font-size:0.76rem;color:var(--a-muted);">{{ __('カテゴリー / タグ') }}</div>
                <div style="font-size:1.3rem;font-weight:800;">{{ $a['categories'] }} / {{ $a['tags'] }}</div>
            </div>
            <div style="background:var(--a-bg);padding:12px;border-radius:8px;border:1px solid var(--a-border);">
                <div style="font-size:0.76rem;color:var(--a-muted);">{{ __('コメント / 添付メディア') }}</div>
                <div style="font-size:1.3rem;font-weight:800;">{{ $a['comments'] }} / {{ $a['attachments'] }}</div>
            </div>
            <div style="background:var(--a-bg);padding:12px;border-radius:8px;border:1px solid var(--a-border);">
                <div style="font-size:0.76rem;color:var(--a-muted);">{{ __('重複スラッグ件数') }}</div>
                <div style="font-size:1.3rem;font-weight:800;color:var(--a-warn);">{{ $a['duplicate_slugs'] }}</div>
            </div>
        </div>

        @if(!empty($a['samples']))
            <h3 style="font-size:0.9rem;margin-bottom:8px;">{{ __('Markdown 変換サンプル（先頭 3 件）') }}</h3>
            @foreach($a['samples'] as $s)
                <div style="background:var(--a-bg);border:1px solid var(--a-border);border-radius:8px;padding:10px;margin-bottom:8px;">
                    <div style="font-weight:700;font-size:0.86rem;">[{{ $s['type'] }} / {{ $s['status'] }}] {{ $s['title'] }} <span style="color:var(--a-muted);font-weight:400;">({{ $s['slug'] }})</span></div>
                    <pre style="white-space:pre-wrap;font-size:0.78rem;color:var(--a-muted);margin-top:6px;">{{ $s['markdown_preview'] }}</pre>
                </div>
            @endforeach
        @endif
    </div>
@endif

@if(session('wp_report'))
    @php $r = session('wp_report'); @endphp
    <div class="card" style="border-color:var(--a-accent);">
        <h2>{{ __('✅ インポート完了レポート') }}</h2>
        <ul style="margin-left:20px;font-size:0.9rem;line-height:1.8;">
            <li>{{ __('記事インポート：') }}<strong>{{ $r['posts_imported'] }} {{ __('件') }}</strong> {{ __('/ 固定ページ：') }}<strong>{{ $r['pages_imported'] }} {{ __('件') }}</strong>{{ __('（重複スキップ：') }}{{ $r['skipped'] }} {{ __('件）') }}</li>
            <li>{{ __('カテゴリー新規作成：') }}<strong>{{ $r['categories_created'] }} {{ __('件') }}</strong> {{ __('/ タグ新規作成：') }}<strong>{{ $r['tags_created'] }} {{ __('件') }}</strong></li>
            <li>{{ __('コメント移行：') }}<strong>{{ $r['comments_imported'] }} {{ __('件') }}</strong></li>
            <li>{{ __('画像自動取り込み：') }}<strong>{{ $r['images_downloaded'] }} {{ __('枚') }}</strong></li>
            <li>{{ __('301 リダイレクト登録：') }}<strong>{{ $r['redirects_created'] }} {{ __('件') }}</strong></li>
        </ul>
    </div>
@endif

<div class="card">
    <h2>{{ __('登録済み 301 リダイレクト一覧（最新 50 件・SEO 引き継ぎ）') }}</h2>
    <table>
        <thead>
            <tr><th>{{ __('旧 URL パス') }}</th><th>{{ __('転送先 (YAP)') }}</th><th>{{ __('ヒット数') }}</th><th>{{ __('操作') }}</th></tr>
        </thead>
        <tbody>
            @forelse($redirects as $rd)
                <tr>
                    <td style="font-family:monospace;font-size:0.82rem;">{{ $rd->source_path }}</td>
                    <td style="font-family:monospace;font-size:0.82rem;color:var(--a-accent);">{{ $rd->target_path }}</td>
                    <td>{{ number_format($rd->hits) }}</td>
                    <td>
                        <form action="{{ route('admin.import_wp.redirect_destroy', $rd) }}" method="post" onsubmit="return confirm({{ json_encode(__('このリダイレクトを削除しますか？')) }});">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:var(--a-muted);">{{ __('登録済みの 301 リダイレクトはありません。') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
