@extends('layouts.admin')

@section('title', 'カテゴリー・タグ管理')
@section('heading', 'カテゴリー・タグ管理')

@section('content')
<div class="grid-2">
    <div class="card">
        <h2>カテゴリー</h2>
        <form action="{{ route('admin.categories.store') }}" method="post" style="margin-bottom:18px;display:grid;gap:10px;">
            @csrf
            <input type="text" name="name" class="input" required placeholder="カテゴリー名 *">
            <input type="text" name="slug" class="input" placeholder="スラッグ（空欄で自動生成）">
            <input type="text" name="description" class="input" placeholder="説明（任意）">
            <button type="submit" class="btn btn-primary btn-sm">カテゴリーを追加</button>
        </form>
        <table>
            <thead><tr><th>名前</th><th>記事数</th><th></th></tr></thead>
            <tbody>
            @foreach($categories as $c)
                <tr>
                    <td>{{ $c->name }} <div style="font-size:0.76rem;color:var(--a-muted);">/{{ $c->slug }}</div></td>
                    <td>{{ $c->posts_count }}</td>
                    <td>
                        <form action="{{ route('admin.categories.destroy', $c) }}" method="post" onsubmit="return confirm('削除しますか？');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">削除</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>タグ</h2>
        <form action="{{ route('admin.tags.store') }}" method="post" style="margin-bottom:18px;display:flex;gap:8px;">
            @csrf
            <input type="text" name="name" class="input" required placeholder="タグ名 *">
            <button type="submit" class="btn btn-primary btn-sm" style="white-space:nowrap;">追加</button>
        </form>
        <table>
            <thead><tr><th>タグ</th><th>記事数</th><th></th></tr></thead>
            <tbody>
            @foreach($tags as $t)
                <tr>
                    <td>#{{ $t->name }}</td>
                    <td>{{ $t->posts_count }}</td>
                    <td>
                        <form action="{{ route('admin.tags.destroy', $t) }}" method="post" onsubmit="return confirm('削除しますか？');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">削除</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
