<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ログイン — YetAnotherPress CMS</title>
    <style>
        body { font-family: "Segoe UI", "Hiragino Sans", system-ui, sans-serif; background: #0b1116; color: #e6eef5; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 20px; }
        .box { width: 100%; max-width: 400px; background: #111921; border: 1px solid #243443; border-radius: 14px; padding: 32px; }
        h1 { font-size: 1.35rem; color: #2ee5a8; margin-bottom: 6px; }
        p { color: #8ca0b3; font-size: 0.86rem; margin-bottom: 22px; }
        label { display: block; font-size: 0.84rem; color: #8ca0b3; margin-bottom: 6px; font-weight: 600; }
        input[type="email"], input[type="password"] { width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid #243443; background: #0b1116; color: #e6eef5; font-size: 0.94rem; margin-bottom: 16px; box-sizing: border-box; }
        button { width: 100%; padding: 11px; border-radius: 8px; border: none; background: #2ee5a8; color: #07130f; font-weight: 800; font-size: 0.95rem; cursor: pointer; }
        .err { background: rgba(239,68,68,0.16); border: 1px solid #ef4444; color: #fecaca; padding: 10px 12px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 16px; }
        .ok { background: rgba(46,229,168,0.12); border: 1px solid #2ee5a8; color: #bff7e2; padding: 10px 12px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 16px; }
    </style>
</head>
<body>
<div class="box">
    <h1>YetAnotherPress CMS</h1>
    <p>retropc.nl-tech-works.net 管理コンソール</p>

    @if(session('status'))<div class="ok">{{ session('status') }}</div>@endif
    @if(session('error'))<div class="err">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

    <form action="{{ route('admin.login.post') }}" method="post">
        @csrf
        <label for="email">メールアドレス</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>

        <label for="password">パスワード</label>
        <input id="password" type="password" name="password" required>

        <label style="display:flex;align-items:center;gap:8px;margin-bottom:18px;font-weight:400;">
            <input type="checkbox" name="remember" value="1"> ログイン状態を保持
        </label>

        <button type="submit">ログイン</button>
    </form>
</div>
</body>
</html>
