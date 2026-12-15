@extends('layouts.blog')

@section('title', ($page->meta_title ?: $page->title) . ' — ' . $siteTitle)

@section('content')
    <article class="prose-card">
        <h1 style="font-size:calc(1.75rem * var(--t-heading-scale));margin-bottom:18px;">{{ $page->title }}</h1>
        <div class="prose">
            {!! $page->content_html !!}
        </div>
    </article>

    @if($commentsEnabled && $page->allow_comments)
        <section class="prose-card" style="margin-top:28px;" id="comments">
            <h3 style="margin-bottom:8px;">コメント・メッセージ ({{ $page->approvedComments->count() }})</h3>
            <p style="color:var(--t-muted);font-size:0.86rem;margin-bottom:16px;">
                ご感想やご質問、レトロPC談義などお気軽にメッセージをどうぞ！（管理者の確認後に公開されます）
            </p>

            @forelse($page->approvedComments as $c)
                <div style="border-bottom:1px solid var(--t-border);padding:14px 0;">
                    <div style="font-size:0.84rem;color:var(--t-muted);margin-bottom:6px;">
                        <strong style="color:var(--t-text);">{{ $c->author_name }}</strong>
                        ・ {{ $c->created_at->format('Y-m-d H:i') }}
                    </div>
                    <p style="white-space:pre-wrap;">{{ $c->body }}</p>
                </div>
            @empty
                <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:18px;">まだコメント・メッセージはありません。</p>
            @endforelse

            @if($securityMode === 'normal')
                <form action="{{ route('blog.page.comment.store', $page->slug) }}" method="post" style="margin-top:20px;display:grid;gap:12px;">
                    @csrf
                    <div style="display:none;" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <input type="text" name="author_name" required maxlength="80" placeholder="お名前 *" value="{{ old('author_name') }}"
                               style="padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                        <input type="email" name="author_email" maxlength="160" placeholder="メールアドレス（任意・非公開）" value="{{ old('author_email') }}"
                               style="padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);">
                    </div>
                    <textarea name="body" required rows="4" maxlength="2000" placeholder="TAMO-3へのメッセージやコメントを入力..."
                              style="padding:10px 12px;border-radius:8px;border:1px solid var(--t-border);background:var(--t-bg);color:var(--t-text);font-family:inherit;">{{ old('body') }}</textarea>
                    <div>
                        <button type="submit" class="btn-cta" style="border:none;cursor:pointer;">メッセージを送信</button>
                    </div>
                </form>
            @endif
        </section>
    @endif
@endsection
