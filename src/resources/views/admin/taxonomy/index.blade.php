@extends('layouts.admin')

@section('title', __('カテゴリー・タグ管理'))
@section('heading', __('カテゴリー・タグ管理'))

@section('content')
<div class="grid-2">
    <div class="card">
        <h2>{{ __('カテゴリー') }}</h2>
        <form action="{{ route('admin.categories.store') }}" method="post" style="margin-bottom:18px;display:grid;gap:10px;">
            @csrf
            <input type="text" name="name" class="input" required placeholder="{{ __('カテゴリー名 *') }}">
            <input type="text" name="slug" class="input" placeholder="{{ __('スラッグ（空欄で自動生成）') }}">
            <input type="text" name="description" class="input" placeholder="{{ __('説明（任意）') }}">
            <button type="submit" class="btn btn-primary btn-sm">{{ __('カテゴリーを追加') }}</button>
        </form>
        <table>
            <thead><tr><th>{{ __('名前') }}</th><th>{{ __('記事数') }}</th><th></th></tr></thead>
            <tbody>
            @foreach($categories as $c)
                <tr>
                    <td>{{ $c->name }} <div style="font-size:0.76rem;color:var(--a-muted);">/{{ $c->slug }}</div></td>
                    <td>{{ $c->posts_count }}</td>
                    <td>
                        <form action="{{ route('admin.categories.destroy', $c) }}" method="post" onsubmit="return confirm({{ json_encode(__('削除しますか？')) }});">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>{{ __('タグ') }}</h2>
        <form action="{{ route('admin.tags.store') }}" method="post" style="margin-bottom:18px;display:flex;gap:8px;">
            @csrf
            <input type="text" name="name" class="input" required placeholder="{{ __('タグ名 *') }}">
            <button type="submit" class="btn btn-primary btn-sm" style="white-space:nowrap;">{{ __('追加') }}</button>
        </form>
        <table>
            <thead><tr><th>{{ __('タグ') }}</th><th>{{ __('記事数') }}</th><th></th></tr></thead>
            <tbody>
            @foreach($tags as $t)
                <tr>
                    <td>#{{ $t->name }}</td>
                    <td>{{ $t->posts_count }}</td>
                    <td>
                        <form action="{{ route('admin.tags.destroy', $t) }}" method="post" onsubmit="return confirm({{ json_encode(__('削除しますか？')) }});">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">{{ __('削除') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
