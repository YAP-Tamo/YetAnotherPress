@extends('layouts.blog')

@section('title', 'ダウンロード（自作ゲーム・ツール配布） — ' . $siteTitle)

@section('content')
    <div style="margin-bottom:24px;">
        <h1 style="font-size:calc(1.6rem * var(--t-heading-scale));margin-bottom:6px;">ダウンロード（自作ゲーム・ツール配布）</h1>
        <p style="color:var(--t-muted);font-size:0.92rem;">
            当研究所で開発したゲーム・レトロPC向けツール・資料を配布しています。すべてのファイルに SHA-256 チェックサムを付与しています。
        </p>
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
