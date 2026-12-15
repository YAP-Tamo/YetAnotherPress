<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('2段階認証 — YetAnotherPress CMS') }}</title>
    <style>
        body { font-family: "Segoe UI", "Hiragino Sans", system-ui, sans-serif; background: #0b1116; color: #e6eef5; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 20px; }
        .box { width: 100%; max-width: 400px; background: #111921; border: 1px solid #243443; border-radius: 14px; padding: 32px; }
        h1 { font-size: 1.3rem; color: #2ee5a8; margin-bottom: 8px; }
        p { color: #8ca0b3; font-size: 0.86rem; margin-bottom: 20px; line-height: 1.6; }
        label { display: block; font-size: 0.84rem; color: #8ca0b3; margin-bottom: 6px; font-weight: 600; }
        input[type="text"] { width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #243443; background: #0b1116; color: #e6eef5; font-size: 1.15rem; letter-spacing: 0.14em; text-align: center; font-family: monospace; margin-bottom: 18px; box-sizing: border-box; }
        button { width: 100%; padding: 11px; border-radius: 8px; border: none; background: #2ee5a8; color: #07130f; font-weight: 800; font-size: 0.95rem; cursor: pointer; }
        .err { background: rgba(239,68,68,0.16); border: 1px solid #ef4444; color: #fecaca; padding: 10px 12px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 16px; }
        .back { display: block; text-align: center; margin-top: 14px; font-size: 0.82rem; color: #8ca0b3; text-decoration: none; }
    </style>
</head>
<body>
<div class="box">
    <h1>{{ __('2段階認証（TOTP）') }}</h1>
    <p>{{ __('認証アプリ（Google Authenticator / 1Password / Authy 等）に表示されている') }} <strong>{{ __('6桁のコード') }}</strong>{{ __('、または') }} <strong>{{ __('リカバリーコード') }}</strong> {{ __('を入力してください。') }}</p>

    @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

    <form action="{{ route('admin.2fa.verify') }}" method="post">
        @csrf
        <label for="code">{{ __('認証コード') }}</label>
        <input id="code" type="text" name="code" required autofocus autocomplete="one-time-code" placeholder="000000">
        <button type="submit">{{ __('認証してログイン') }}</button>
    </form>

    <a href="{{ route('admin.login') }}" class="back">{{ __('← ログイン画面へ戻る') }}</a>
</div>
</body>
</html>
