@extends('layouts.admin')

@section('title', __('ユーザー・権限管理'))
@section('heading', __('ユーザー・ロール管理'))

@section('content')
<div class="grid-2">
    <div class="card">
        <h2>{{ __('新規ユーザー追加') }}</h2>
        <p style="font-size:0.82rem;color:var(--a-muted);margin-bottom:14px;">
            <strong>designer</strong> {{ __('ロールを付与すると、サーバー設定やセキュリティ設定に触れずに Visual Theme Studio でデザイン編集ができます。') }}
        </p>
        <form action="{{ route('admin.users.store') }}" method="post">
            @csrf
            <div class="field"><label>{{ __('表示名 *') }}</label><input type="text" name="name" class="input" required></div>
            <div class="field"><label>{{ __('メールアドレス *') }}</label><input type="email" name="email" class="input" required></div>
            <div class="field"><label>{{ __('初期パスワード（10文字以上）*') }}</label><input type="password" name="password" class="input" required minlength="10"></div>
            <div class="field">
                <label>{{ __('ロール *') }}</label>
                <select name="role">
                    <option value="designer">{{ __('designer（デザイナー：Visual Theme Studio + 記事）') }}</option>
                    <option value="editor">{{ __('editor（編集者：記事 + コメント管理）') }}</option>
                    <option value="author">{{ __('author（著者：記事作成・編集）') }}</option>
                    <option value="admin">{{ __('admin（システム管理者：全権限）') }}</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('ユーザーを作成') }}</button>
        </form>
    </div>

    <div class="card">
        <h2>{{ __('登録ユーザー一覧') }}</h2>
        <table>
            <thead><tr><th>{{ __('ユーザー') }}</th><th>{{ __('ロール / 状態') }}</th><th>{{ __('操作') }}</th></tr></thead>
            <tbody>
            @foreach($users as $u)
                <tr>
                    <td>
                        <strong>{{ $u->name }}</strong>
                        <div style="font-size:0.78rem;color:var(--a-muted);">{{ $u->email }}</div>
                        <div style="font-size:0.74rem;color:var(--a-muted);">{{ __('最終ログイン:') }} {{ $u->last_login_at?->format('Y-m-d H:i') ?? __('なし') }}</div>
                    </td>
                    <td colspan="2">
                        <form action="{{ route('admin.users.update', $u) }}" method="post" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                            @csrf @method('PUT')
                            <select name="role" style="width:auto;padding:5px 8px;font-size:0.8rem;">
                                @foreach(['admin','designer','editor','author'] as $r)
                                    <option value="{{ $r }}" @selected($u->role === $r)>{{ $r }}</option>
                                @endforeach
                            </select>
                            <label style="font-size:0.8rem;display:inline-flex;align-items:center;gap:4px;">
                                <input type="checkbox" name="is_active" value="1" @checked($u->is_active)> {{ __('有効') }}
                            </label>
                            <input type="password" name="new_password" placeholder="{{ __('新パスワード(任意)') }}" class="input" style="width:150px;padding:5px 8px;font-size:0.8rem;">
                            <button type="submit" class="btn btn-ghost btn-sm">{{ __('更新') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
