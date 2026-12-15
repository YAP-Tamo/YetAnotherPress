@php($al = \App\Services\AdminLocale::class)
<!DOCTYPE html>
<html lang="{{ $al::current() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $al::t('login_title') }}</title>
    <style>
        body { font-family: "Segoe UI", "Hiragino Sans", system-ui, sans-serif; background: #0b1116; color: #e6eef5; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 20px; }
        .box { width: 100%; max-width: 400px; background: #111921; border: 1px solid #243443; border-radius: 14px; padding: 32px; }
        .top-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
        h1 { font-size: 1.35rem; color: #2ee5a8; margin: 0; }
        .lang-sw { display: flex; gap: 6px; font-size: 0.78rem; }
        .lang-sw a { color: #8ca0b3; text-decoration: none; padding: 3px 8px; border-radius: 6px; border: 1px solid #243443; }
        .lang-sw a.active { color: #07130f; background: #2ee5a8; border-color: #2ee5a8; font-weight: 700; }
        p { color: #8ca0b3; font-size: 0.86rem; margin-bottom: 22px; }
        label { display: block; font-size: 0.84rem; color: #8ca0b3; margin-bottom: 6px; font-weight: 600; }
        input[type="email"], input[type="password"] { width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid #243443; background: #0b1116; color: #e6eef5; font-size: 0.94rem; margin-bottom: 16px; box-sizing: border-box; }
        button { width: 100%; padding: 11px; border-radius: 8px; border: none; background: #2ee5a8; color: #07130f; font-weight: 800; font-size: 0.95rem; cursor: pointer; }
        .err { background: rgba(239,68,68,0.16); border: 1px solid #ef4444; color: #fecaca; padding: 10px 12px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 16px; }
        .ok { background: rgba(46,229,168,0.12); border: 1px solid #2ee5a8; color: #bff7e2; padding: 10px 12px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 16px; }
    </style>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" href="/favicon.ico" sizes="any">
</head>
<body>
<div class="box">
    <div class="top-row">
        <h1>YetAnotherPress CMS</h1>
        <div class="lang-sw">
            <select aria-label="{{ $al::t('lang_label') }}" onchange="if(this.value) window.location.href=this.value;" style="background:#0b1116;color:#e6eef5;border:1px solid #243443;border-radius:6px;padding:4px 8px;font-size:0.78rem;cursor:pointer;">
                @foreach($al::supported() as $code => $meta)
                    <option value="{{ route('admin.locale.switch', ['lang' => $code]) }}" @selected($al::current() === $code)>
                        {{ $meta['flag'] }} {{ $meta['native'] }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
    <p>{{ request()->getHost() }} — {{ $al::t('login_subtitle') }}</p>

    @if(session('status'))<div class="ok">{{ session('status') }}</div>@endif
    @if(session('error'))<div class="err">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

    <form action="{{ route('admin.login.post') }}" method="post">
        @csrf
        <label for="email">{{ $al::t('email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>

        <label for="password">{{ $al::t('password') }}</label>
        <input id="password" type="password" name="password" required>

        <label style="display:flex;align-items:center;gap:8px;margin-bottom:18px;font-weight:400;">
            <input type="checkbox" name="remember" value="1">
            <span>{{ $al::t('remember') }}</span>
        </label>

        <button type="submit">{{ $al::t('login_btn') }}</button>
    </form>

    <div style="margin-top:18px;text-align:center;">
        <a href="{{ route('blog.index') }}" style="color:#8ca0b3;font-size:0.82rem;text-decoration:none;">{{ $al::t('back_site') }}</a>
    </div>
</div>
</body>
</html>