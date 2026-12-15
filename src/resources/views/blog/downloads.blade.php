@extends('layouts.blog')

@section('title', ($ui['downloads'] ?? 'Downloads') . ' — ' . $siteTitle)

@section('content')
    <div style="margin-bottom:24px;">
        <h1 style="font-size:calc(1.6rem * var(--t-heading-scale));margin-bottom:6px;">{{ $ui['downloads'] ?? 'Downloads' }}</h1>
        <p style="color:var(--t-muted);font-size:0.92rem;">
            {{ $currentLang === "ja" ? "ソフトウェア・公式ドキュメント・配布資料をダウンロードできます。すべてのファイルに SHA-256 チェックサムを付与しています。" : "Download official packages, documentation, and resources. Every file includes a SHA-256 checksum." }}
        </p>
    </div>

        <div id="yap-beta-notice" style="margin-bottom:20px;padding:14px 18px;border-radius:10px;border:1px solid #f59e0b;background:rgba(245,158,11,0.10);font-size:0.88rem;line-height:1.65;">
        @if($currentLang === 'ja')
            <strong>⚠️ パブリックβ版（v0.9.1-beta）に関するご案内：</strong><br>
            YetAnotherPress は日本語をベースに開発を進めているパブリックβ版です。<code>APP_LOCALE=en</code> による英語サイト起動および管理画面の英語切替（🇯🇵/🇺🇸）に対応していますが、詳細な管理サブ画面やエラーメッセージの一部にまだ日本語表記が残っている箇所があります。正式版 v1.0.0 に向けて順次多言語化を仕上げておりますので、お気づきの点は <a href="/contact" style="text-decoration:underline;font-weight:700;">お問い合わせ</a> よりぜひお知らせください。
        @else
            <strong>⚠️ Public Beta Notice (v0.9.1-beta — Localization Status):</strong><br>
            YetAnotherPress originated in Japanese and is currently in Public Beta ahead of v1.0.0. Setting <code>APP_LOCALE=en</code> in <code>.env</code> launches your site in English by default, and the Admin Console now includes a built-in <strong>Japanese / English switcher</strong>. Some deeper admin sub-labels or notices may still contain Japanese text while we complete full internationalization for v1.0.0. Feedback is warmly welcomed via our <a href="{{ $langPrefix }}/contact" style="text-decoration:underline;font-weight:700;">Contact page</a>!
        @endif
    </div>

    @if($downloads->isEmpty())
        <div class="prose-card">
            <p style="color:var(--t-muted);">現在公開中の配布ファイルはありません。</p>
        </div>
    @else
        <div style="display:grid;gap:18px;">
            @foreach($downloads as $dl)
                <article class="card">
                    <div class="card-body">
                        <div class="card-meta">
                            <span class="badge-pin">{{ $dl->category }}</span>
                            <span class="badge-cat">v{{ $dl->version }}</span>
                            <span>{{ $dl->formattedSize() }}</span>
                            <span>DL数: {{ number_format($dl->download_count) }}</span>
                            <span>更新: {{ $dl->updated_at->format('Y-m-d') }}</span>
                        </div>
                        <h2 class="card-title" style="margin-bottom:8px;">{{ $dl->title }}</h2>
                        @if($dl->description)
                            <p style="color:var(--t-muted);font-size:0.92rem;margin-bottom:14px;white-space:pre-wrap;">{{ $dl->description }}</p>
                        @endif
                        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;padding-top:12px;border-top:1px solid var(--t-border);">
                            <div style="font-family:ui-monospace,monospace;font-size:0.74rem;color:var(--t-muted);word-break:break-all;">
                                <strong>File:</strong> {{ $dl->original_name }}<br>
                                <strong>SHA-256:</strong> {{ $dl->sha256 }}
                            </div>
                            <a href="{{ route('blog.downloads.file', $dl->slug) }}" class="btn-cta" style="white-space:nowrap;">
                                ダウンロード ({{ $dl->formattedSize() }})
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
