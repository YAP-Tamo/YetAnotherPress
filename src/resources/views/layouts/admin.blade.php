<!DOCTYPE html>
<html lang="{{ \App\Services\AdminLocale::current() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '管理画面') — YetAnotherPress</title>
    <style>
        :root {
            --a-bg: #0b1116;
            --a-panel: #111921;
            --a-panel-2: #17222d;
            --a-border: #243443;
            --a-text: #e6eef5;
            --a-muted: #8ca0b3;
            --a-accent: #2ee5a8;
            --a-blue: #38bdf8;
            --a-warn: #f59e0b;
            --a-danger: #ef4444;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "Segoe UI", "Hiragino Sans", "Yu Gothic UI", system-ui, sans-serif;
            background: var(--a-bg);
            color: var(--a-text);
            display: flex;
            min-height: 100vh;
            line-height: 1.6;
        }
        a { color: var(--a-blue); text-decoration: none; }
        a:hover { text-decoration: underline; }

        .admin-nav {
            width: 244px;
            background: var(--a-panel);
            border-right: 1px solid var(--a-border);
            padding: 20px 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex-shrink: 0;
        }
        .admin-brand {
            font-weight: 800;
            font-size: 1.1rem;
            color: var(--a-accent);
            padding: 6px 10px 14px;
            border-bottom: 1px solid var(--a-border);
            margin-bottom: 8px;
        }
        .admin-brand small { display: block; font-size: 0.72rem; color: var(--a-muted); font-weight: 500; }
        .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 9px 12px;
            border-radius: 8px;
            color: var(--a-text);
            font-size: 0.9rem;
            font-weight: 600;
        }
        .nav-link:hover { background: var(--a-panel-2); text-decoration: none; }
        .nav-link.active { background: rgba(46, 229, 168, 0.14); color: var(--a-accent); }
        .nav-section { font-size: 0.72rem; color: var(--a-muted); padding: 12px 12px 4px; text-transform: uppercase; letter-spacing: 0.06em; }

        .admin-main { flex: 1; min-width: 0; padding: 26px 32px; }
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--a-border);
            flex-wrap: wrap;
        }
        .topbar h1 { font-size: 1.45rem; }

        .card {
            background: var(--a-panel);
            border: 1px solid var(--a-border);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .card h2 { font-size: 1.05rem; margin-bottom: 14px; color: var(--a-text); }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.86rem;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
        }
        .btn:hover { opacity: 0.9; text-decoration: none; }
        .btn-primary { background: var(--a-accent); color: #07130f; }
        .btn-blue { background: var(--a-blue); color: #07131a; }
        .btn-warn { background: var(--a-warn); color: #1a1000; }
        .btn-danger { background: var(--a-danger); color: #fff; }
        .btn-ghost { background: var(--a-panel-2); color: var(--a-text); border-color: var(--a-border); }
        .btn-sm { padding: 5px 10px; font-size: 0.78rem; }

        .field { margin-bottom: 14px; }
        .field label { display: block; font-size: 0.84rem; font-weight: 600; color: var(--a-muted); margin-bottom: 5px; }
        .input, select, textarea {
            width: 100%;
            padding: 9px 12px;
            border-radius: 8px;
            border: 1px solid var(--a-border);
            background: var(--a-bg);
            color: var(--a-text);
            font-size: 0.9rem;
            font-family: inherit;
        }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--a-border); vertical-align: top; }
        th { color: var(--a-muted); font-weight: 600; font-size: 0.8rem; }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
        }
        .badge-ok { background: rgba(46, 229, 168, 0.16); color: var(--a-accent); }
        .badge-warn { background: rgba(245, 158, 11, 0.18); color: var(--a-warn); }
        .badge-danger { background: rgba(239, 68, 68, 0.2); color: #fca5a5; }
        .badge-muted { background: var(--a-panel-2); color: var(--a-muted); }

        .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 18px; font-size: 0.9rem; }
        .alert-ok { background: rgba(46, 229, 168, 0.12); border: 1px solid var(--a-accent); color: #bff7e2; }
        .alert-err { background: rgba(239, 68, 68, 0.14); border: 1px solid var(--a-danger); color: #fecaca; }

        @media (max-width: 960px) {
            body { flex-direction: column; }
            .admin-nav { width: 100%; border-right: none; border-bottom: 1px solid var(--a-border); }
            .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; }
        }
    </style>
    @stack('styles')
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" href="/favicon.ico" sizes="any">
</head>
<body>
<aside class="admin-nav">
    <div class="admin-brand">
        YetAnotherPress CMS
        <small>Security-First &amp; Visual Studio</small>
    </div>

    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">{{ \App\Services\AdminLocale::t('nav_dashboard') }}</a>

    <a href="{{ route('admin.analytics.index') }}" class="nav-link {{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}">📊 {{ \App\Services\AdminLocale::isEnglish() ? 'Analytics' : 'アクセス解析' }}</a>
    <div class="nav-section">コンテンツ</div>
    <a href="{{ route('admin.posts.index', ['type' => 'post']) }}" class="nav-link {{ request()->routeIs('admin.posts.*') && request('type', 'post') !== 'page' ? 'active' : '' }}">{{ \App\Services\AdminLocale::t('nav_posts') }}</a>
    <a href="{{ route('admin.posts.index', ['type' => 'page']) }}" class="nav-link {{ request()->routeIs('admin.posts.*') && request('type') === 'page' ? 'active' : '' }}">{{ \App\Services\AdminLocale::t('nav_pages') }}</a>
    <a href="{{ route('admin.taxonomy.index') }}" class="nav-link {{ request()->routeIs('admin.taxonomy.*') ? 'active' : '' }}">{{ \App\Services\AdminLocale::t('nav_taxonomy') }}</a>
    <a href="{{ route('admin.media.index') }}" class="nav-link {{ request()->routeIs('admin.media.*') ? 'active' : '' }}">{{ \App\Services\AdminLocale::t('nav_media') }}</a>
    <a href="{{ route('admin.downloads.index') }}" class="nav-link {{ request()->routeIs('admin.downloads.*') ? 'active' : '' }}">
        <span>{{ \App\Services\AdminLocale::t('nav_downloads') }}</span>
        <span class="badge badge-muted">DL</span>
    </a>
    @if(auth()->user()->canModerate())
        <a href="{{ route('admin.comments.index') }}" class="nav-link {{ request()->routeIs('admin.comments.*') ? 'active' : '' }}">{{ \App\Services\AdminLocale::t('nav_comments') }}</a>
    @endif

    @if(auth()->user()->canDesign())
        <div class="nav-section">{{ \App\Services\AdminLocale::t('sec_design') }}</div>
        <a href="{{ route('admin.studio.index') }}" class="nav-link {{ request()->routeIs('admin.studio.*') ? 'active' : '' }}">
            <span>Visual Theme Studio</span>
            <span class="badge badge-ok">LIVE</span>
        </a>
    @endif

    @if(auth()->user()->isAdmin())
        <div class="nav-section">{{ \App\Services\AdminLocale::t('sec_ops') }}</div>
        <a href="{{ route('admin.ai.index') }}" class="nav-link {{ request()->routeIs('admin.ai.*') ? 'active' : '' }}">
            <span>{{ \App\Services\AdminLocale::t('nav_ai') }}</span>
            <span class="badge badge-ok">AI</span>
        </a>
        <a href="{{ route('admin.api_tokens.index') }}" class="nav-link {{ request()->routeIs('admin.api_tokens.*') ? 'active' : '' }}">
            <span>{{ \App\Services\AdminLocale::t('nav_api') }}</span>
            <span class="badge badge-muted">API</span>
        </a>
        <a href="{{ route('admin.ads.index') }}" class="nav-link {{ request()->routeIs('admin.ads.*') ? 'active' : '' }}">
            <span>{{ \App\Services\AdminLocale::t('nav_ads') }}</span>
            <span class="badge badge-warn">AD</span>
        </a>
        <a href="{{ route('admin.import_wp.index') }}" class="nav-link {{ request()->routeIs('admin.import_wp.*') ? 'active' : '' }}">
            <span>{{ \App\Services\AdminLocale::t('nav_import') }}</span>
            <span class="badge badge-muted">IMP</span>
        </a>
        <a href="{{ route('admin.corporate.index') }}" class="nav-link {{ request()->routeIs('admin.corporate.*') ? 'active' : '' }}">
            <span>{{ \App\Services\AdminLocale::t('nav_corporate') }}</span>
            <span class="badge badge-ok">CORP</span>
        </a>
        <a href="{{ route('admin.inquiries.index') }}" class="nav-link {{ request()->routeIs('admin.inquiries.*') ? 'active' : '' }}">
            <span>{{ \App\Services\AdminLocale::t('nav_inquiries') }}</span>
            <span class="badge badge-blue" style="background:rgba(56,189,248,0.18);color:var(--a-blue);">CRM</span>
        </a>
        <a href="{{ route('admin.shop.index') }}" class="nav-link {{ request()->routeIs('admin.shop.*') ? 'active' : '' }}">
            <span>{{ \App\Services\AdminLocale::t('nav_shop') }}</span>
            <span class="badge badge-ok">EC</span>
        </a>
        <a href="{{ route('admin.security.index') }}" class="nav-link {{ request()->routeIs('admin.security.*') ? 'active' : '' }}">
            <span>{{ \App\Services\AdminLocale::t('nav_security') }}</span>
            <span class="badge badge-warn">SOC</span>
        </a>
        <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">{{ \App\Services\AdminLocale::t('nav_users') }}</a>
    @endif

    <div class="nav-section">{{ \App\Services\AdminLocale::t('sec_account') }}</div>
    <a href="{{ route('admin.2fa.setup') }}" class="nav-link {{ request()->routeIs('admin.2fa.*') ? 'active' : '' }}">
        <span>{{ \App\Services\AdminLocale::t('nav_2fa') }}</span>
        <span class="badge {{ auth()->user()->totp_enabled ? 'badge-ok' : 'badge-warn' }}">
            {{ auth()->user()->totp_enabled ? 'ON' : 'OFF' }}
        </span>
    </a>

    <div style="margin-top:auto;padding-top:16px;border-top:1px solid var(--a-border);display:grid;gap:8px;">
        <div style="display:flex;gap:6px;margin-bottom:4px;"><a href="{{ route('admin.locale.switch', ['lang' => 'ja']) }}" class="btn btn-sm {{ \App\Services\AdminLocale::current() === 'ja' ? 'btn-primary' : 'btn-ghost' }}" style="flex:1;justify-content:center;">🇯🇵 日本語</a><a href="{{ route('admin.locale.switch', ['lang' => 'en']) }}" class="btn btn-sm {{ \App\Services\AdminLocale::current() === 'en' ? 'btn-primary' : 'btn-ghost' }}" style="flex:1;justify-content:center;">🇺🇸 EN</a></div>
        <a href="{{ route('blog.index') }}" target="_blank" class="btn btn-ghost btn-sm">{{ \App\Services\AdminLocale::t('view_site') }}</a>
        <div style="font-size:0.76rem;color:var(--a-muted);padding:0 4px;">
            {{ auth()->user()->name }} ({{ auth()->user()->role }})
        </div>
        <form action="{{ route('admin.logout') }}" method="post">
            @csrf
            <button type="submit" class="btn btn-ghost btn-sm" style="width:100%;">{{ \App\Services\AdminLocale::t('logout') }}</button>
        </form>
        <div style="font-size:0.68rem;color:var(--a-muted);padding:4px 4px 0;line-height:1.4;">
            &copy; 2026 YetAnotherPress<br>v0.9.1-beta (MIT License)
        </div>
    </div>
</aside>

<main class="admin-main">
    <div class="topbar">
        <h1>@yield('heading', '管理画面')</h1>
        <div>@yield('actions')</div>
    </div>

    @if(session('status'))
        <div class="alert alert-ok">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-err">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-err">
            <ul style="margin-left:18px;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>
@stack('scripts')
@if(\App\Services\AdminLocale::isEnglish())
<script>
(function(){
    const yapEnPhraseMap = @json(\App\Services\AdminLocale::enPhraseMap());
    const main = document.querySelector('main') || document.body;
    const walker = document.createTreeWalker(main, NodeFilter.SHOW_TEXT, null);
    let node;
    while ((node = walker.nextNode())) {
        const raw = node.nodeValue;
        const t = raw ? raw.trim() : '';
        if (t && yapEnPhraseMap[t]) {
            node.nodeValue = raw.replace(t, yapEnPhraseMap[t]);
        }
    }
})();
</script>
@endif
</body>
</html>
