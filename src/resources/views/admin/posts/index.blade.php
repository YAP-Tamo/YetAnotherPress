@extends('layouts.admin')

@section('title', $type === 'page' ? __('固定ページ管理') : __('記事管理'))
@section('heading', $type === 'page' ? __('固定ページ一覧') : __('記事一覧'))

@section('actions')
    <a href="{{ route('admin.posts.create', ['type' => $type]) }}" class="btn btn-primary">+ {{ __('新規作成') }}</a>
@endsection

@section('content')
    <div class="card">
        <table>
            <thead>
            <tr>
                <th>{{ __('タイトル') }}</th>
                @if($type === 'post')<th>{{ __('カテゴリー') }}</th>@endif
                <th>{{ __('ステータス') }}</th>
                <th>{{ __('公開日時') }}</th>
                <th>{{ __('操作') }}</th>
            </tr>
            </thead>
            <tbody>
            @forelse($posts as $post)
                <tr>
                    <td>
                        <a href="{{ route('admin.posts.edit', $post) }}" style="font-weight:700;">{{ $post->title }}</a>
                        @if($post->is_pinned)<span class="badge badge-ok">PIN</span>@endif
                        <div style="font-size:0.78rem;color:var(--a-muted);">/{{ $post->type === 'page' ? 'page' : 'post' }}/{{ $post->slug }}</div>
                    </td>
                    @if($type === 'post')
                        <td>{{ $post->category?->name ?? '—' }}</td>
                    @endif
                    <td>
                        <span class="badge {{ $post->status === 'published' ? 'badge-ok' : ($post->status === 'scheduled' ? 'badge-warn' : 'badge-muted') }}">
                            {{ $post->status }}
                        </span>
                    </td>
                    <td style="color:var(--a-muted);">{{ $post->published_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td style="display:flex;gap:6px;">
                        <a href="{{ route('admin.posts.edit', $post) }}" class="btn btn-ghost btn-sm">{{ __('編集') }}</a>
                        @if($post->status === 'published')
                            <a href="{{ $post->type === 'page' ? route('blog.page', $post->slug) : route('blog.post', $post->slug) }}" target="_blank" class="btn btn-ghost btn-sm">{{ __('表示') }}</a>
                        @endif
                        <form action="{{ route('admin.posts.destroy', $post) }}" method="post" onsubmit="return confirm({{ json_encode(__('削除しますか？')) }});">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:var(--a-muted);">{{ __('データがありません。') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
