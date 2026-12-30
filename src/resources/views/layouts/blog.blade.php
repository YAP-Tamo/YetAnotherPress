<!DOCTYPE html>
<html lang="{{ $currentLang ?? 'ja' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $siteTitle)</title>
    <meta name="description" content="@yield('description', $siteTagline)">
    <link rel="canonical" href="{{ url()->current() }}">
    @php
        $defaultOgImage = !empty($theme['header_banner_url'])
            ? url($theme['header_banner_url'])
            : (!empty($theme['logo_url']) ? url($theme['logo_url']) : '');
    @endphp
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ $siteTitle }}">
    <meta property="og:title" content="@yield('og_title', $siteTitle)">
    <meta property="og:description" content="@yield('description', $siteTagline)">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="{{ ($currentLang ?? 'ja') === 'ja' ? 'ja_JP' : ($currentLang ?? 'en') }}">
    @if($defaultOgImage)
        <meta property="og:image" content="@yield('og_image', $defaultOgImage)">
        <meta name="twitter:image" content="@yield('og_image', $defaultOgImage)">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', $siteTitle)">
    <meta name="twitter:description" content="@yield('description', $siteTagline)">
    @yield('structured_data')
    @if(!empty($orgJsonLd))
        {!! $orgJsonLd !!}
    @endif
    @if(!empty($corp['ga4_measurement_id']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($corp['ga4_measurement_id']) }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ $corp['ga4_measurement_id'] }}');
        </script>
    @endif
    @if(!empty($languages) && count($languages) > 1 && isset($pathWithoutLang))
        @foreach($languages as $lc => $linfo)
            @php $altPath = $lc === 'ja' ? $pathWithoutLang : '/' . $lc . ($pathWithoutLang === '/' ? '' : $pathWithoutLang); @endphp
            <link rel="alternate" hreflang="{{ $lc }}" href="{{ url($altPath) }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ url($pathWithoutLang) }}">
    @endif
    <link rel="icon" href="{{ \App\Models\SiteSetting::faviconUrl() }}">
    <link rel="alternate" type="application/rss+xml" title="{{ $siteTitle }} RSS" href="{{ route('blog.feed') }}">
    @if(!empty($adSettings['enabled']) && !empty($adSettings['adsense_auto_ads']) && !empty($adSettings['adsense_client_id']))
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ urlencode($adSettings['adsense_client_id']) }}" crossorigin="anonymous"></script>
    @endif
    <style>
        {!! $themeCss !!}

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            background: var(--t-bg);
            color: var(--t-text);
            font-family: var(--t-font-body);
            font-size: var(--t-font-size);
            line-height: var(--t-line-height);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        a { color: var(--t-primary); text-decoration: none; transition: color 0.15s, opacity 0.15s, border-color 0.15s, background-color 0.15s; }
        a:hover { opacity: 0.88; text-decoration: underline; }
        h1, h2, h3, h4 { font-family: var(--t-font-heading); line-height: 1.4; }
        img { max-width: 100%; height: auto; }

        .wrap { max-width: var(--t-max-width); margin: 0 auto; padding: 0 20px; width: 100%; }

        .preview-banner {
            background: var(--t-secondary);
            color: #111;
            text-align: center;
            padding: 6px 12px;
            font-size: 0.82rem;
            font-weight: 700;
        }
        .readonly-banner {
            background: #b45309;
            color: #fff;
            text-align: center;
            padding: 8px 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        /* Header - Classic Blog Banner + Sticky Nav */
        .site-header {
            background: var(--t-header-bg);
            border-bottom: 1px solid var(--t-border);
            position: relative;
            z-index: 40;
        }
        .header-top-stripe {
            height: 5px;
            background: linear-gradient(90deg, #16a34a 0%, #22c55e 40%, #4ade80 75%, #f59e0b 100%);
        }
        .header-banner-area {
            padding: 18px 0 14px;
            text-align: center;
            background: linear-gradient(180deg, var(--t-header-bg) 0%, var(--t-surface-alt) 100%);
        }
        .header-banner-link {
            display: inline-block;
            max-width: 100%;
            line-height: 0;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(22, 163, 74, 0.16);
            border: 2px solid var(--t-border);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .header-banner-link:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 26px rgba(22, 163, 74, 0.24);
            opacity: 1;
            text-decoration: none;
        }
        .header-banner-img {
            display: block;
            width: 100%;
            max-width: 960px;
            height: auto;
        }
        .header-tagline {
            margin-top: 10px;
            font-size: 0.86rem;
            color: var(--t-muted);
            font-weight: 500;
        }

        /* Fallback compact header when no wide banner is set */
        .header-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 16px 0;
            flex-wrap: wrap;
        }
        .header-centered .header-inner {
            flex-direction: column;
            text-align: center;
            gap: 10px;
        }
        .header-left .header-inner {
            justify-content: flex-start;
            gap: 32px;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-family: var(--t-font-heading);
            font-size: calc(1.25rem * var(--t-heading-scale));
            font-weight: 800;
            color: var(--t-text);
            letter-spacing: -0.01em;
        }
        .brand-logo {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid var(--t-border);
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.14);
        }
        .brand:hover { text-decoration: none; }
        .brand small {
            display: block;
            font-size: 0.75rem;
            font-weight: 400;
            color: var(--t-muted);
        }

        /* Global Navigation Bar */
        .global-nav-bar {
            background: var(--t-header-bg);
            border-top: 1px solid var(--t-border);
            border-bottom: 2px solid var(--t-primary);
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 3px 12px rgba(20, 83, 45, 0.06);
        }
        .global-nav-inner {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex-wrap: wrap;
            padding: 8px 0;
        }
        .site-nav {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            font-size: 0.92rem;
            font-weight: 700;
        }
        .site-nav a {
            color: var(--t-text);
            padding: 7px 14px;
            border-radius: 8px;
            transition: background-color 0.15s, color 0.15s;
        }
        .site-nav a:hover {
            background: var(--t-surface-alt);
            color: var(--t-primary);
            text-decoration: none;
            opacity: 1;
        }
        .site-nav a.is-active {
            background: var(--t-primary);
            color: #ffffff;
        }
        .nav-admin-link {
            font-size: 0.8rem;
            padding: 5px 12px !important;
            border: 1px solid var(--t-border);
            border-radius: 999px !important;
            color: var(--t-muted) !important;
        }
        .lang-switcher {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-left: 8px;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid var(--t-border);
            background: var(--t-surface-alt);
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--t-text);
        }
        .lang-switcher select {
            border: none;
            background: transparent;
            color: var(--t-text);
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            outline: none;
        }
        .badge-lang {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
            padding: 2px 8px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.72rem;
        }
        .ad-slot {
            margin: 18px 0;
            padding: 10px;
            border-radius: var(--t-radius);
            background: var(--t-surface);
            border: 1px solid var(--t-border);
            text-align: center;
            overflow: hidden;
        }
        .ad-label {
            font-size: 0.68rem;
            letter-spacing: 0.08em;
            color: var(--t-muted);
            margin-bottom: 6px;
        }
        .pr-notice {
            font-size: 0.76rem;
            color: var(--t-muted);
            background: var(--t-surface-alt);
            border: 1px solid var(--t-border);
            padding: 6px 12px;
            border-radius: 8px;
            margin-bottom: 16px;
        }

        /* Hero (optional) */
        .hero {
            padding: 36px 0 30px;
            border-bottom: 1px solid var(--t-border);
        }
        .hero-gradient {
            background: linear-gradient(135deg, var(--t-surface) 0%, var(--t-bg) 100%);
        }
        .hero-bordered .hero-box {
            border: 1px solid var(--t-border);
            background: var(--t-surface);
            border-radius: var(--t-radius);
            padding: 28px 32px;
            box-shadow: var(--t-shadow);
        }
        .hero-badge {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.78rem;
            color: var(--t-primary);
            border: 1px solid var(--t-border);
            background: var(--t-surface-alt);
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 12px;
        }
        .hero h1 {
            font-size: clamp(1.5rem, 3vw, calc(2.1rem * var(--t-heading-scale)));
            margin-bottom: 10px;
        }
        .hero p {
            color: var(--t-muted);
            max-width: 680px;
            margin-bottom: 18px;
        }
        .btn-cta {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--t-primary);
            color: #ffffff;
            font-weight: 700;
            padding: 10px 20px;
            border-radius: calc(var(--t-radius) * 0.65);
            font-size: 0.92rem;
            border: none;
            cursor: pointer;
        }
        .btn-cta:hover { text-decoration: none; opacity: 0.92; }

        /* Category bar */
        .cat-bar-wrap {
            background: var(--t-surface);
            border-bottom: 1px solid var(--t-border);
        }
        .cat-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            padding: 12px 0;
        }
        .cat-bar-label {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--t-muted);
            margin-right: 4px;
        }
        .cat-pill {
            font-size: 0.83rem;
            font-weight: 600;
            padding: 5px 14px;
            border-radius: 999px;
            background: var(--t-surface-alt);
            border: 1px solid var(--t-border);
            color: var(--t-text);
        }
        .cat-pill:hover, .cat-pill.is-active {
            background: var(--t-primary);
            border-color: var(--t-primary);
            color: #ffffff;
            text-decoration: none;
            opacity: 1;
        }
        .cat-new-badge {
            display: inline-flex;
            align-items: center;
            margin-left: 5px;
            padding: 1px 6px;
            border-radius: 999px;
            background: #ef4444;
            color: #ffffff;
            font-size: 0.62rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            line-height: 1.3;
            vertical-align: middle;
        }
        .cat-pill.is-active .cat-new-badge, .cat-pill:hover .cat-new-badge {
            background: #fef08a;
            color: #713f12;
        }

        /* Main grid */
        main { flex: 1; padding: 30px 0 56px; }
        .layout-grid {
            display: grid;
            gap: 28px;
            align-items: start;
        }
        .layout-sidebar-right { grid-template-columns: minmax(0, 1fr) 310px; }
        .layout-sidebar-left { grid-template-columns: 310px minmax(0, 1fr); }
        .layout-sidebar-none { grid-template-columns: minmax(0, 1fr); }

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
            padding-left: 12px;
            border-left: 5px solid var(--t-primary);
        }
        .section-heading h2 {
            font-size: 1.18rem;
            font-weight: 800;
            color: var(--t-text);
        }
        .section-heading span {
            font-size: 0.8rem;
            color: var(--t-muted);
        }

        /* Post listings */
        .posts-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
        .posts-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .posts-classic { display: grid; grid-template-columns: 1fr; gap: 18px; }
        .posts-magazine { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
        .posts-magazine > article:first-child { grid-column: 1 / -1; }
        .posts-horizontal { display: grid; grid-template-columns: 1fr; gap: 18px; }
        .posts-horizontal .card { flex-direction: row; align-items: stretch; }
        .posts-horizontal .card > a {
            flex: 0 0 280px;
            width: 280px;
            display: block;
            overflow: hidden;
        }
        .posts-horizontal .card-thumb {
            width: 100%;
            height: 100%;
            min-height: 185px;
            aspect-ratio: auto;
            object-fit: cover;
            display: block;
            border-bottom: none;
            border-right: 1px solid var(--t-border);
        }
        .posts-horizontal .card-accent-bar {
            width: 6px;
            height: auto;
            flex-shrink: 0;
            background: linear-gradient(180deg, var(--t-primary), #4ade80);
        }
        .posts-horizontal .card-body {
            flex: 1;
            min-width: 0;
            justify-content: center;
        }
        /* Thumbnail fit: contain mode (prevent cropping for diagrams / retro PC / screenshots) */
        .thumb-fit-contain .card-thumb {
            object-fit: contain;
            background: var(--t-surface-alt);
            padding: 6px;
        }
        .thumb-fit-contain .posts-horizontal .card > a {
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--t-surface-alt);
            border-right: 1px solid var(--t-border);
            padding: 8px;
        }
        .thumb-fit-contain .posts-horizontal .card-thumb {
            width: 100%;
            height: auto;
            max-height: 220px;
            min-height: 0;
            aspect-ratio: auto;
            object-fit: contain;
            border-right: none;
            background: transparent;
            padding: 0;
        }

        .card {
            background: var(--t-surface);
            border: 1px solid var(--t-border);
            border-radius: var(--t-radius);
            box-shadow: var(--t-shadow);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }
        .card:hover {
            transform: translateY(-3px);
            border-color: var(--t-primary);
            box-shadow: 0 12px 26px rgba(22, 163, 74, 0.12);
        }
        .card-thumb {
            width: 100%;
            aspect-ratio: 16 / 9;
            object-fit: cover;
            border-bottom: 1px solid var(--t-border);
        }
        .card-accent-bar {
            height: 4px;
            background: linear-gradient(90deg, var(--t-primary), #4ade80);
        }
        .card-body { padding: var(--t-pad); flex: 1; display: flex; flex-direction: column; }
        .card-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            font-size: 0.78rem;
            color: var(--t-muted);
            margin-bottom: 10px;
        }
        .badge-cat {
            background: var(--t-surface-alt);
            color: var(--t-primary);
            border: 1px solid var(--t-border);
            padding: 2px 10px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.75rem;
        }
        .badge-cat:hover {
            background: var(--t-primary);
            color: #ffffff;
            text-decoration: none;
            opacity: 1;
        }
        .badge-pin {
            background: var(--t-secondary);
            color: #ffffff;
            padding: 2px 9px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.72rem;
        }
        .card-title {
            font-size: calc(1.08rem * var(--t-heading-scale));
            font-weight: 800;
            margin-bottom: 10px;
            line-height: 1.45;
        }
        .card-title a { color: var(--t-text); }
        .card-title a:hover { color: var(--t-primary); text-decoration: none; }
        .card-excerpt { color: var(--t-muted); font-size: 0.9rem; margin-bottom: 14px; flex: 1; line-height: 1.65; }
        .card-footer-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: auto;
            padding-top: 10px;
            border-top: 1px dashed var(--t-border);
        }
        .tag-row { display: flex; flex-wrap: wrap; gap: 6px; }
        .tag-chip {
            font-size: 0.75rem;
            color: var(--t-muted);
            background: var(--t-surface-alt);
            border: 1px solid var(--t-border);
            padding: 2px 8px;
            border-radius: 6px;
        }
        .tag-chip:hover {
            border-color: var(--t-primary);
            color: var(--t-primary);
            text-decoration: none;
        }
        .read-more-link {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--t-primary);
            white-space: nowrap;
        }

        /* Sidebar */
        .sidebar { display: flex; flex-direction: column; gap: 20px; }
        .widget {
            background: var(--t-surface);
            border: 1px solid var(--t-border);
            border-radius: var(--t-radius);
            padding: 20px;
            box-shadow: var(--t-shadow);
        }
        .widget h3 {
            font-size: 0.95rem;
            font-weight: 800;
            margin-bottom: 14px;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--t-surface-alt);
            color: var(--t-text);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .widget h3::before {
            content: "";
            display: inline-block;
            width: 4px;
            height: 16px;
            border-radius: 4px;
            background: var(--t-primary);
        }
        .widget ul { list-style: none; display: grid; gap: 8px; font-size: 0.9rem; }
        .widget li a {
            color: var(--t-text);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            padding: 6px 8px;
            border-radius: 8px;
        }
        .widget li a:hover {
            background: var(--t-surface-alt);
            color: var(--t-primary);
            text-decoration: none;
            opacity: 1;
        }
        .widget-count {
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--t-primary);
            background: var(--t-surface-alt);
            border: 1px solid var(--t-border);
            padding: 1px 8px;
            border-radius: 999px;
        }
        .widget input[type="search"] {
            width: 100%;
            padding: 9px 12px;
            border-radius: 8px;
            border: 1px solid var(--t-border);
            background: var(--t-bg);
            color: var(--t-text);
            font-size: 0.9rem;
        }
        .widget input[type="search"]:focus {
            outline: 2px solid var(--t-primary);
            border-color: var(--t-primary);
        }

        /* Profile Card Widget (Top-right / Sidebar top) */
        .widget-profile {
            padding: 0;
            overflow: hidden;
        }
        .profile-cover {
            height: 54px;
            background: linear-gradient(135deg, #16a34a 0%, #4ade80 65%, #a7f3d0 100%);
            position: relative;
        }
        .profile-body {
            padding: 0 20px 20px;
            text-align: center;
        }
        .profile-avatar {
            width: 78px;
            height: 78px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--t-surface);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.14);
            margin-top: -39px;
            position: relative;
            z-index: 2;
            background: #0d1b1e;
        }
        .profile-name {
            font-size: 1.04rem;
            font-weight: 800;
            color: var(--t-text);
            margin-top: 8px;
        }
        .profile-role {
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--t-primary);
            margin-top: 2px;
            margin-bottom: 10px;
        }
        .profile-bio {
            font-size: 0.85rem;
            color: var(--t-muted);
            line-height: 1.65;
            text-align: left;
            margin-bottom: 12px;
        }
        .profile-tags {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 6px;
            margin-bottom: 14px;
        }
        .profile-tag {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--t-primary);
            background: var(--t-surface-alt);
            border: 1px solid var(--t-border);
            padding: 2px 9px;
            border-radius: 999px;
        }
        .profile-btn {
            display: inline-block;
            width: 100%;
            padding: 8px 14px;
            border-radius: 8px;
            background: var(--t-surface-alt);
            border: 1px solid var(--t-border);
            color: var(--t-primary);
            font-size: 0.84rem;
            font-weight: 700;
            text-align: center;
        }
        .profile-btn:hover {
            background: var(--t-primary);
            border-color: var(--t-primary);
            color: #ffffff;
            text-decoration: none;
            opacity: 1;
        }

        /* Article prose */
        .prose-card {
            background: var(--t-surface);
            border: 1px solid var(--t-border);
            border-radius: var(--t-radius);
            padding: calc(var(--t-pad) * 1.2);
            box-shadow: var(--t-shadow);
        }
        .prose h2 {
            font-size: calc(1.38rem * var(--t-heading-scale));
            margin: 28px 0 12px;
            padding: 6px 12px;
            border-left: 5px solid var(--t-primary);
            background: var(--t-surface-alt);
            border-radius: 0 8px 8px 0;
        }
        .prose h3 {
            font-size: calc(1.15rem * var(--t-heading-scale));
            margin: 22px 0 10px;
            padding-bottom: 4px;
            border-bottom: 2px solid var(--t-surface-alt);
        }
        .prose p { margin-bottom: 16px; }
        .prose ul, .prose ol { margin: 0 0 16px 24px; }
        .prose li { margin-bottom: 6px; }
        .prose blockquote {
            border-left: 4px solid var(--t-primary);
            background: var(--t-surface-alt);
            padding: 12px 16px;
            margin: 18px 0;
            border-radius: 0 8px 8px 0;
            color: var(--t-muted);
        }
        .prose pre {
            background: #14221a;
            color: #dff7e6;
            padding: 16px;
            border-radius: 10px;
            overflow-x: auto;
            margin: 18px 0;
            border: 1px solid var(--t-border);
            font-size: 0.88rem;
        }
        .prose code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            background: var(--t-surface-alt);
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.88em;
        }
        .prose pre code { background: transparent; padding: 0; }
        .prose hr { border: none; border-top: 1px solid var(--t-border); margin: 26px 0; }

        /* Rich Tables & Charts */
        .yap-table-wrap { overflow-x: auto; margin: 20px 0; border-radius: 10px; border: 1px solid var(--t-border); }
        .yap-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; background: var(--t-surface); }
        .yap-table th { background: var(--t-surface-alt); color: var(--t-text); font-weight: 700; padding: 10px 14px; border-bottom: 2px solid var(--t-primary); white-space: nowrap; }
        .yap-table td { padding: 9px 14px; border-bottom: 1px solid var(--t-border); color: var(--t-text); }
        .yap-table tbody tr:nth-child(even) { background: rgba(29, 185, 84, 0.04); }
        .yap-chart-box {
            margin: 22px 0;
            padding: 18px;
            border-radius: var(--t-radius);
            background: var(--t-surface);
            border: 1px solid var(--t-border);
            box-shadow: var(--t-shadow);
            text-align: center;
        }
        .yap-chart-title { font-weight: 800; font-size: 1rem; margin-bottom: 12px; color: var(--t-text); }
        .yap-chart-canvas { width: 100%; max-width: 680px; height: auto; display: block; margin: 0 auto; }
        .yap-chart-legend { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 12px; font-size: 0.8rem; color: var(--t-muted); }
        .yap-chart-legend-item { display: inline-flex; align-items: center; gap: 5px; }
        .yap-chart-dot { width: 11px; height: 11px; border-radius: 3px; display: inline-block; }
        .yap-embed-box {
            margin: 22px 0;
            padding: 12px;
            border-radius: var(--t-radius);
            background: var(--t-surface);
            border: 1px solid var(--t-border);
            box-shadow: var(--t-shadow);
        }
        .yap-embed-16x9 {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            border-radius: 8px;
            overflow: hidden;
            background: #0d1612;
        }
        .yap-embed-16x9 iframe {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }
        .yap-embed-cap {
            margin-top: 8px;
            font-size: 0.82rem;
            color: var(--t-muted);
            text-align: center;
        }
        .share-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px dashed var(--t-border);
        }
        .share-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            border: 1px solid var(--t-border);
            background: var(--t-surface-alt);
            color: var(--t-text);
            cursor: pointer;
            text-decoration: none;
        }
        .share-btn:hover {
            background: var(--t-primary);
            border-color: var(--t-primary);
            color: #ffffff;
            text-decoration: none;
            opacity: 1;
        }
        .yap-faq-list { display: grid; gap: 10px; margin: 20px 0; }
        .yap-faq-item {
            background: var(--t-surface);
            border: 1px solid var(--t-border);
            border-radius: 10px;
            padding: 12px 16px;
        }
        .yap-faq-item summary {
            cursor: pointer;
            font-weight: 700;
            color: var(--t-text);
            list-style: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .yap-faq-q {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            border-radius: 999px;
            background: var(--t-primary);
            color: #ffffff;
            font-size: 0.76rem;
            flex-shrink: 0;
        }
        .yap-faq-a {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px dashed var(--t-border);
            color: var(--t-muted);
            font-size: 0.92rem;
        }
        .cookie-banner {
            position: fixed;
            left: 16px;
            right: 16px;
            bottom: 16px;
            z-index: 999;
            max-width: 680px;
            margin: 0 auto;
            background: #14221a;
            color: #e8f5ec;
            border: 1px solid #22c55e;
            border-radius: 12px;
            padding: 14px 18px;
            display: none;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            box-shadow: 0 12px 32px rgba(0,0,0,0.35);
            font-size: 0.84rem;
        }

        /* Footer */
        .site-footer {
            background: var(--t-footer-bg);
            border-top: 2px solid var(--t-border);
            color: var(--t-muted);
            padding: 28px 0;
            font-size: 0.86rem;
        }
        .footer-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        /* Pagination */
        .pager { display: flex; gap: 10px; margin-top: 28px; justify-content: center; }
        .pager a, .pager span {
            padding: 7px 14px;
            border-radius: 8px;
            border: 1px solid var(--t-border);
            background: var(--t-surface);
            color: var(--t-text);
            font-size: 0.88rem;
            font-weight: 600;
        }
        .pager a:hover {
            border-color: var(--t-primary);
            color: var(--t-primary);
            text-decoration: none;
        }

        @media (min-width: 1600px) {
            .wrap { padding: 0 28px; }
            .layout-sidebar-right { grid-template-columns: minmax(0, 1fr) 340px; gap: 34px; }
            .layout-sidebar-left { grid-template-columns: 340px minmax(0, 1fr); gap: 34px; }
            .posts-horizontal .card > a { flex: 0 0 320px; width: 320px; }
        }

        @media (max-width: 900px) {
            .layout-sidebar-right, .layout-sidebar-left { grid-template-columns: 1fr; }
            .posts-grid-2, .posts-grid-3, .posts-magazine { grid-template-columns: 1fr; }
            .header-banner-area { padding: 12px 0 10px; }
            .global-nav-inner { justify-content: flex-start; overflow-x: auto; flex-wrap: nowrap; }
            .site-nav { flex-wrap: nowrap; white-space: nowrap; }
        }

        @media (max-width: 640px) {
            .posts-horizontal .card { flex-direction: column; }
            .posts-horizontal .card > a { flex: none; width: 100%; }
            .posts-horizontal .card-thumb {
                width: 100%;
                height: auto;
                min-height: 0;
                aspect-ratio: 16 / 9;
                border-right: none;
                border-bottom: 1px solid var(--t-border);
            }
            .posts-horizontal .card-accent-bar {
                width: 100%;
                height: 4px;
                background: linear-gradient(90deg, var(--t-primary), #4ade80);
            }
            .thumb-fit-contain .posts-horizontal .card > a {
                border-right: none;
                border-bottom: 1px solid var(--t-border);
            }
            .thumb-fit-contain .posts-horizontal .card-thumb {
                max-height: 260px;
                border-bottom: none;
            }
        }
    </style>
</head>
<body class="thumb-fit-{{ $theme['layout']['thumb_fit'] ?? 'cover' }}">
@php $sampleNotice = \App\Models\SiteSetting::getValue('sample_notice_banner', ''); @endphp
@if($sampleNotice)
<div style="background:#1e293b;color:#f8fafc;border-bottom:2px solid #f59e0b;padding:9px 16px;text-align:center;font-size:0.82rem;line-height:1.55;position:relative;z-index:1200;">
    <span style="display:inline-block;background:#f59e0b;color:#0f172a;font-weight:800;font-size:0.72rem;padding:1px 8px;border-radius:999px;margin-right:8px;vertical-align:middle;">SAMPLE</span>
    <span style="vertical-align:middle;">{{ $sampleNotice }}</span>
</div>
@endif
@if($isStudioPreview)
    <div class="preview-banner">Visual Theme Studio ライブプレビュー表示中（まだ公開されていません）</div>
@endif
@if($securityMode === 'read_only')
    <div class="readonly-banner">セキュリティ保護モード（読み取り専用）で稼働中です。閲覧のみ可能です。</div>
@endif

<header class="site-header header-{{ $theme['layout']['header_style'] ?? 'split' }}">
    <div class="header-top-stripe"></div>

    @if(!empty($theme['header_banner_url']))
        <div class="header-banner-area">
            <div class="wrap">
                <a href="{{ ($langPrefix ?? '') ?: '/' }}" class="header-banner-link" aria-label="{{ $siteTitle }}">
                    <img src="{{ $theme['header_banner_url'] }}" alt="{{ $siteTitle }}" class="header-banner-img">
                </a>
                @if($siteTagline)
                    <p class="header-tagline">{{ $siteTagline }}</p>
                @endif
            </div>
        </div>
    @else
        <div class="wrap header-inner">
            <a href="{{ route('blog.index') }}" class="brand">
                @if(!empty($theme['logo_url']))
                    <img src="{{ $theme['logo_url'] }}" alt="{{ $siteTitle }}" class="brand-logo">
                @endif
                <span>
                    {{ $siteTitle }}
                    @if($siteTagline)<small>{{ $siteTagline }}</small>@endif
                </span>
            </a>
            <nav class="site-nav">
                @foreach($theme['menu'] ?? [] as $item)
                    @php
                        $rawUrl = $item['url'] ?? '/';
                        $localizedUrl = str_starts_with($rawUrl, '/#')
                            ? (($langPrefix ?? '') !== '' ? ($langPrefix . substr($rawUrl, 1)) : $rawUrl)
                            : (str_starts_with($rawUrl, '/') && !str_starts_with($rawUrl, '/feed')
                                ? (($langPrefix ?? '') . ($rawUrl === '/' ? '' : $rawUrl) ?: '/')
                                : $rawUrl);
                        $itemPath = trim(parse_url($localizedUrl, PHP_URL_PATH) ?: '/', '/');
                        $currentPath = trim(request()->path(), '/');
                        $isActive = !str_contains($rawUrl, '#') && (($itemPath === '' && $currentPath === '') || ($itemPath !== '' && $currentPath === $itemPath));
                    @endphp
                    <a href="{{ $localizedUrl }}" class="{{ $isActive ? 'is-active' : '' }}">{{ $item['label'] }}</a>
                @endforeach
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="nav-admin-link">{{ $currentLang === "ja" ? "管理画面" : "Admin" }}</a>
                @endauth
                @if(!empty($languages) && count($languages) > 1)
                    <label class="lang-switcher" title="Language / 言語切替">
                        <span>🌐</span>
                        <select aria-label="Language" onchange="if(this.value) window.location.href=this.value;">
                            @foreach($languages as $lc => $linfo)
                                @php $targetUrl = $lc === 'ja' ? ($pathWithoutLang ?? '/') : '/' . $lc . (($pathWithoutLang ?? '/') === '/' ? '' : $pathWithoutLang); @endphp
                                <option value="{{ $targetUrl }}" @selected(($currentLang ?? 'ja') === $lc)>
                                    {{ $linfo['flag'] }} {{ $linfo['native'] }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </nav>
        </div>
    @endif
</header>

@if(!empty($theme['header_banner_url']))
    <div class="global-nav-bar">
        <div class="wrap global-nav-inner">
            <nav class="site-nav">
                @foreach($theme['menu'] ?? [] as $item)
                    @php
                        $rawUrl = $item['url'] ?? '/';
                        $localizedUrl = str_starts_with($rawUrl, '/#')
                            ? (($langPrefix ?? '') !== '' ? ($langPrefix . substr($rawUrl, 1)) : $rawUrl)
                            : (str_starts_with($rawUrl, '/') && !str_starts_with($rawUrl, '/feed')
                                ? (($langPrefix ?? '') . ($rawUrl === '/' ? '' : $rawUrl) ?: '/')
                                : $rawUrl);
                        $itemPath = trim(parse_url($localizedUrl, PHP_URL_PATH) ?: '/', '/');
                        $currentPath = trim(request()->path(), '/');
                        $isActive = !str_contains($rawUrl, '#') && (($itemPath === '' && $currentPath === '') || ($itemPath !== '' && $currentPath === $itemPath));
                    @endphp
                    <a href="{{ $localizedUrl }}" class="{{ $isActive ? 'is-active' : '' }}">{{ $item['label'] }}</a>
                @endforeach
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="nav-admin-link">{{ $currentLang === "ja" ? "管理画面" : "Admin" }}</a>
                @endauth
                @if(!empty($languages) && count($languages) > 1)
                    <label class="lang-switcher" title="Language / 言語切替">
                        <span>🌐</span>
                        <select aria-label="Language" onchange="if(this.value) window.location.href=this.value;">
                            @foreach($languages as $lc => $linfo)
                                @php $targetUrl = $lc === 'ja' ? ($pathWithoutLang ?? '/') : '/' . $lc . (($pathWithoutLang ?? '/') === '/' ? '' : $pathWithoutLang); @endphp
                                <option value="{{ $targetUrl }}" @selected(($currentLang ?? 'ja') === $lc)>
                                    {{ $linfo['flag'] }} {{ $linfo['native'] }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                @endif
            </nav>
        </div>
    </div>
@endif

@yield('hero')

@if(($theme['sections']['show_category_bar'] ?? true) && $allCategories->isNotEmpty())
    <div class="cat-bar-wrap">
        <div class="wrap">
            <div class="cat-bar">
                <span class="cat-bar-label">{{ $ui['theme'] ?? 'テーマ:' }}</span>
                <a href="{{ ($langPrefix ?? '') ?: '/' }}" class="cat-pill {{ ($pathWithoutLang ?? '/') === '/' ? 'is-active' : '' }}">
                    {{ $ui['all'] ?? 'すべて' }}
                    @if(!empty($hasFreshPosts))<span class="cat-new-badge" title="Updated within 24h">NEW</span>@endif
                </a>
                @foreach($allCategories as $cat)
                    <a href="{{ ($langPrefix ?? '') . '/category/' . $cat->slug }}" class="cat-pill {{ ($pathWithoutLang ?? '') === '/category/' . $cat->slug ? 'is-active' : '' }}">
                        {{ $cat->name }} ({{ $cat->posts_count }})
                        @if(in_array($cat->id, $freshCategoryIds ?? [], true))<span class="cat-new-badge" title="Updated within 24h">NEW</span>@endif
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif

@php $headerAdHtml = \App\Services\AdManager::renderSlot('header_below', $currentLang ?? 'ja'); @endphp
@if($headerAdHtml !== '')
    <div class="wrap">{!! $headerAdHtml !!}</div>
@endif

<main>
    <div class="wrap">
        @php $sbPos = $theme['layout']['sidebar_position'] ?? 'right'; @endphp
        <div class="layout-grid layout-sidebar-{{ $sbPos }}">
            @if($sbPos === 'left')
                @include('blog.partials.sidebar')
            @endif

            <div class="main-col">
                @if(session('status'))
                    <div style="background:var(--t-surface-alt);border:1px solid var(--t-primary);padding:12px 16px;border-radius:10px;margin-bottom:20px;">
                        {{ session('status') }}
                    </div>
                @endif
                @if(session('error'))
                    <div style="background:#fef2f2;border:1px solid #ef4444;color:#991b1b;padding:12px 16px;border-radius:10px;margin-bottom:20px;">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </div>

            @if($sbPos === 'right')
                @include('blog.partials.sidebar')
            @endif
        </div>
    </div>
</main>

<footer class="site-footer">
    <div class="wrap footer-inner">
        <div>{{ $theme['footer_text'] ?? '© ' . date('Y') . ' ' . $siteTitle }}</div>
        <div style="display:flex;gap:14px;flex-wrap:wrap;">
            <a href="{{ ($langPrefix ?? '') . '/contact' }}">Contact</a>
            <a href="{{ ($langPrefix ?? '') . '/news' }}">News</a>
            <a href="{{ ($langPrefix ?? '') . '/page/privacy-policy' }}">Privacy Policy</a>
            <a href="{{ route('blog.feed') }}">RSS</a>
            <a href="{{ route('blog.sitemap') }}">Sitemap</a>
            @if(config('yetanotherpress.admin_path', 'admin') === 'admin')
                <a href="{{ route('admin.login') }}">Admin</a>
            @endif
        </div>
    </div>
</footer>

@if(!empty($corp['cookie_banner_enabled']))
<div id="yap-cookie-banner" class="cookie-banner">
    <span>
        🍪 {{ ($currentLang ?? 'ja') === 'ja'
            ? '当サイトでは利便性向上・アクセス解析のために Cookie を使用しています。'
            : 'This website uses cookies to improve user experience and analyze traffic.' }}
        <a href="{{ ($langPrefix ?? '') . '/page/privacy-policy' }}" style="color:#4ade80;text-decoration:underline;">Privacy Policy</a>
    </span>
    <button type="button" class="btn-cta" style="padding:6px 14px;font-size:0.8rem;" onclick="localStorage.setItem('yap_cookie_ok','1');document.getElementById('yap-cookie-banner').style.display='none';">
        {{ ($currentLang ?? 'ja') === 'ja' ? '同意する' : 'Accept' }}
    </button>
</div>
<script>
if (!localStorage.getItem('yap_cookie_ok')) {
    document.getElementById('yap-cookie-banner').style.display = 'flex';
}
</script>
@endif
<script>
(function renderYapCharts() {
    const boxes = document.querySelectorAll('[data-yap-chart]');
    if (!boxes.length) return;
    const PALETTE = ['#1db954', '#0ea5e9', '#f59e0b', '#ec4899', '#8b5cf6', '#14b8a6', '#ef4444', '#84cc16'];
    const textColor = getComputedStyle(document.documentElement).getPropertyValue('--t-text').trim() || '#1c2e22';
    const mutedColor = getComputedStyle(document.documentElement).getPropertyValue('--t-muted').trim() || '#526f5c';
    const borderColor = getComputedStyle(document.documentElement).getPropertyValue('--t-border').trim() || '#c2e7cd';

    boxes.forEach(box => {
        let spec;
        try { spec = JSON.parse(box.getAttribute('data-yap-chart')); } catch (_) { return; }
        const canvas = box.querySelector('canvas');
        const legend = box.querySelector('.yap-chart-legend');
        if (!canvas || !spec.labels || !spec.datasets || !spec.datasets.length) return;

        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const W = 680, H = 340;
        canvas.width = W * dpr;
        canvas.height = H * dpr;
        const ctx = canvas.getContext('2d');
        ctx.scale(dpr, dpr);
        ctx.clearRect(0, 0, W, H);
        ctx.font = '12px "Segoe UI", "Hiragino Sans", sans-serif';
        const unit = spec.unit || '';

        if (spec.type === 'pie' || spec.type === 'doughnut') {
            const vals = spec.datasets[0].data.map(v => Math.max(0, Number(v) || 0));
            const sum = vals.reduce((a, b) => a + b, 0) || 1;
            const cx = W / 2, cy = H / 2, r = Math.min(W, H) * 0.38;
            let start = -Math.PI / 2;
            vals.forEach((v, i) => {
                const ang = (v / sum) * Math.PI * 2;
                ctx.beginPath();
                ctx.moveTo(cx, cy);
                ctx.arc(cx, cy, r, start, start + ang);
                ctx.closePath();
                ctx.fillStyle = PALETTE[i % PALETTE.length];
                ctx.fill();
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 2;
                ctx.stroke();

                const mid = start + ang / 2;
                const pct = Math.round((v / sum) * 100);
                if (pct >= 5) {
                    const lx = cx + Math.cos(mid) * (r * 0.68);
                    const ly = cy + Math.sin(mid) * (r * 0.68);
                    ctx.fillStyle = '#ffffff';
                    ctx.font = 'bold 12px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(pct + '%', lx, ly);
                }
                start += ang;
            });
            if (spec.type === 'doughnut') {
                ctx.beginPath();
                ctx.arc(cx, cy, r * 0.52, 0, Math.PI * 2);
                ctx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--t-surface').trim() || '#ffffff';
                ctx.fill();
            }
            if (legend) {
                legend.innerHTML = spec.labels.map((lb, i) =>
                    `<span class="yap-chart-legend-item"><span class="yap-chart-dot" style="background:${PALETTE[i % PALETTE.length]}"></span>${lb}: ${vals[i] ?? 0}${unit}</span>`
                ).join('');
            }
            return;
        }

        // Bar / Line chart
        const padL = 58, padR = 24, padT = 24, padB = 46;
        const cw = W - padL - padR, ch = H - padT - padB;
        const allVals = spec.datasets.flatMap(d => d.data.map(v => Number(v) || 0));
        const maxVal = Math.max(1, ...allVals) * 1.15;

        // Horizontal grid & Y labels
        ctx.strokeStyle = borderColor;
        ctx.fillStyle = mutedColor;
        ctx.lineWidth = 1;
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        for (let g = 0; g <= 4; g++) {
            const y = padT + ch - (ch * g / 4);
            const v = Math.round((maxVal * g / 4) * 10) / 10;
            ctx.beginPath(); ctx.moveTo(padL, y); ctx.lineTo(W - padR, y); ctx.stroke();
            ctx.fillText(v + unit, padL - 8, y);
        }

        const n = spec.labels.length;
        const step = cw / Math.max(1, n);

        if (spec.type === 'bar') {
            const dCount = spec.datasets.length;
            const groupW = step * 0.72;
            const barW = Math.max(8, (groupW / dCount) - 3);
            spec.datasets.forEach((ds, di) => {
                ctx.fillStyle = PALETTE[di % PALETTE.length];
                spec.labels.forEach((_, li) => {
                    const v = Number(ds.data[li]) || 0;
                    const bh = (v / maxVal) * ch;
                    const bx = padL + li * step + (step - groupW) / 2 + di * (barW + 3);
                    const by = padT + ch - bh;
                    ctx.fillRect(bx, by, barW, bh);
                    ctx.fillStyle = textColor;
                    ctx.textAlign = 'center';
                    ctx.font = 'bold 11px sans-serif';
                    ctx.fillText(v + unit, bx + barW / 2, by - 8);
                    ctx.fillStyle = PALETTE[di % PALETTE.length];
                });
            });
        } else {
            // Line chart
            spec.datasets.forEach((ds, di) => {
                const col = PALETTE[di % PALETTE.length];
                ctx.strokeStyle = col;
                ctx.lineWidth = 3;
                ctx.beginPath();
                const pts = [];
                spec.labels.forEach((_, li) => {
                    const v = Number(ds.data[li]) || 0;
                    const px = padL + li * step + step / 2;
                    const py = padT + ch - (v / maxVal) * ch;
                    pts.push([px, py, v]);
                    if (li === 0) ctx.moveTo(px, py); else ctx.lineTo(px, py);
                });
                ctx.stroke();
                pts.forEach(([px, py, v]) => {
                    ctx.beginPath(); ctx.arc(px, py, 5, 0, Math.PI * 2);
                    ctx.fillStyle = '#ffffff'; ctx.fill();
                    ctx.strokeStyle = col; ctx.lineWidth = 2.5; ctx.stroke();
                    ctx.fillStyle = textColor; ctx.textAlign = 'center'; ctx.font = 'bold 11px sans-serif';
                    ctx.fillText(v + unit, px, py - 12);
                });
            });
        }

        // X axis labels
        ctx.fillStyle = textColor;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        ctx.font = '12px "Segoe UI", "Hiragino Sans", sans-serif';
        spec.labels.forEach((lb, li) => {
            const lx = padL + li * step + step / 2;
            ctx.fillText(String(lb).slice(0, 12), lx, padT + ch + 10);
        });

        if (legend) {
            legend.innerHTML = spec.datasets.map((ds, di) =>
                `<span class="yap-chart-legend-item"><span class="yap-chart-dot" style="background:${PALETTE[di % PALETTE.length]}"></span>${ds.label}</span>`
            ).join('');
        }
    });
})();
// Lazy-load Google <model-viewer> only when a 3D model is present on the page
if (document.querySelector('model-viewer')) {
    const s = document.createElement('script');
    s.type = 'module';
    s.src = 'https://ajax.googleapis.com/ajax/libs/model-viewer/3.5.0/model-viewer.min.js';
    document.head.appendChild(s);
}
</script>
@php
    $extLinkConfirm = \App\Models\SiteSetting::getValue('external_link_confirm', '1') === '1';
    $extLang = $currentLang ?? 'ja';
    $extI18nMap = [
        'ja' => ['title' => '外部サイトへ移動します', 'desc' => 'このリンクは当サイト外の外部ページを開きます。URLをご確認のうえ、新しいタブで開いてください。', 'open' => '新しいタブで開く ↗', 'cancel' => 'キャンセル'],
        'en' => ['title' => 'Leaving This Site', 'desc' => 'You are about to visit an external website. Please verify the URL and open it in a new tab.', 'open' => 'Open in New Tab ↗', 'cancel' => 'Cancel'],
        'zh' => ['title' => '即将前往外部网站', 'desc' => '此链接将打开本站以外的外部页面。请确认网址后在新标签页中打开。', 'open' => '在新标签页打开 ↗', 'cancel' => '取消'],
        'zh-tw' => ['title' => '即將前往外部網站', 'desc' => '此連結將開啟本站以外的外部頁面。請確認網址後在新分頁中開啟。', 'open' => '在新分頁開啟 ↗', 'cancel' => '取消'],
        'ko' => ['title' => '외부 사이트로 이동합니다', 'desc' => '이 링크는 외부 웹사이트로 연결됩니다. URL을 확인한 후 새 탭에서 여세요.', 'open' => '새 탭에서 열기 ↗', 'cancel' => '취소'],
        'es' => ['title' => 'Saliendo de este sitio', 'desc' => 'Estás a punto de visitar un sitio web externo. Verifica la URL y ábrela en una pestaña nueva.', 'open' => 'Abrir en nueva pestaña ↗', 'cancel' => 'Cancelar'],
        'fr' => ['title' => 'Vous quittez ce site', 'desc' => 'Ce lien ouvre un site web externe. Vérifiez l’URL avant de l’ouvrir dans un nouvel onglet.', 'open' => 'Ouvrir dans un nouvel onglet ↗', 'cancel' => 'Annuler'],
        'de' => ['title' => 'Sie verlassen diese Website', 'desc' => 'Dieser Link führt zu einer externen Website. Bitte prüfen Sie die URL und öffnen Sie sie in einem neuen Tab.', 'open' => 'In neuem Tab öffnen ↗', 'cancel' => 'Abbrechen'],
        'pt' => ['title' => 'Saindo deste site', 'desc' => 'Você está prestes a acessar um site externo. Verifique a URL e abra em uma nova aba.', 'open' => 'Abrir em nova aba ↗', 'cancel' => 'Cancelar'],
        'it' => ['title' => 'Stai lasciando questo sito', 'desc' => 'Stai per visitare un sito web esterno. Controlla l’URL e aprilo in una nuova scheda.', 'open' => 'Apri in una nuova scheda ↗', 'cancel' => 'Annulla'],
        'ru' => ['title' => 'Переход на внешний сайт', 'desc' => 'Вы переходите на внешний веб-сайт. Проверьте адрес и откройте его в новой вкладке.', 'open' => 'Открыть в новой вкладке ↗', 'cancel' => 'Отмена'],
    ];
    $extT = $extI18nMap[$extLang] ?? $extI18nMap['en'];
@endphp
<style>
.yap-ext-backdrop{position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.58);backdrop-filter:blur(3px);display:none;align-items:center;justify-content:center;padding:16px}
.yap-ext-backdrop.is-open{display:flex}
.yap-ext-dialog{background:var(--t-surface,#fff);color:var(--t-text,#0f172a);border:1px solid var(--t-border,#e2e8f0);border-radius:14px;max-width:460px;width:100%;padding:22px 24px;box-shadow:0 20px 50px rgba(0,0,0,.28);text-align:left}
.yap-ext-title{font-size:1.05rem;font-weight:700;margin:0 0 8px;display:flex;align-items:center;gap:8px}
.yap-ext-desc{font-size:.88rem;color:var(--t-muted,#64748b);margin:0 0 12px;line-height:1.6}
.yap-ext-url{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.8rem;background:var(--t-surface-alt,#f8fafc);border:1px solid var(--t-border,#e2e8f0);border-radius:8px;padding:8px 10px;word-break:break-all;margin:0 0 18px;color:var(--t-text,#0f172a)}
.yap-ext-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}
.yap-ext-btn{padding:8px 16px;border-radius:8px;font-size:.86rem;font-weight:700;cursor:pointer;border:1px solid var(--t-border,#cbd5e1);background:transparent;color:var(--t-text,#0f172a)}
.yap-ext-btn-primary{background:var(--t-primary,#0f766e);color:#fff;border-color:var(--t-primary,#0f766e)}
.yap-ext-btn-primary:hover{opacity:.92}
</style>
<div id="yap-ext-modal" class="yap-ext-backdrop" role="dialog" aria-modal="true" aria-labelledby="yap-ext-title">
    <div class="yap-ext-dialog">
        <h3 id="yap-ext-title" class="yap-ext-title">⚠️ {{ $extT['title'] }}</h3>
        <p class="yap-ext-desc">{{ $extT['desc'] }}</p>
        <div id="yap-ext-url" class="yap-ext-url"></div>
        <div class="yap-ext-actions">
            <button type="button" id="yap-ext-cancel" class="yap-ext-btn">{{ $extT['cancel'] }}</button>
            <button type="button" id="yap-ext-proceed" class="yap-ext-btn yap-ext-btn-primary">{{ $extT['open'] }}</button>
        </div>
    </div>
</div>
<script>
(function () {
    const confirmEnabled = {{ $extLinkConfirm ? 'true' : 'false' }};
    const isExternalLink = (a) => {
        const raw = a.getAttribute('href');
        if (!raw || raw.startsWith('#') || raw.startsWith('mailto:') || raw.startsWith('tel:') || raw.startsWith('javascript:')) return false;
        try {
            const u = new URL(raw, window.location.href);
            return (u.protocol === 'http:' || u.protocol === 'https:') && u.hostname !== window.location.hostname;
        } catch (_) {
            return false;
        }
    };

    // Always ensure external links and standalone API docs open in a new tab safely
    document.querySelectorAll('a[href]').forEach((a) => {
        const raw = a.getAttribute('href') || '';
        if (isExternalLink(a) || raw === '/api/docs' || raw.endsWith('/api/docs')) {
            a.setAttribute('target', '_blank');
            a.setAttribute('rel', 'noopener noreferrer');
        }
    });

    if (!confirmEnabled) return;

    const modal = document.getElementById('yap-ext-modal');
    const urlBox = document.getElementById('yap-ext-url');
    const btnCancel = document.getElementById('yap-ext-cancel');
    const btnProceed = document.getElementById('yap-ext-proceed');
    let pendingUrl = '';

    const closeModal = () => {
        modal.classList.remove('is-open');
        pendingUrl = '';
    };

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest('a[href]');
        if (!a || a.hasAttribute('data-yap-no-confirm')) return;
        if (!isExternalLink(a)) return;
        e.preventDefault();
        pendingUrl = a.href;
        urlBox.textContent = pendingUrl;
        modal.classList.add('is-open');
        btnProceed.focus();
    });

    btnCancel.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal(); });
    btnProceed.addEventListener('click', () => {
        if (pendingUrl) window.open(pendingUrl, '_blank', 'noopener,noreferrer');
        closeModal();
    });
})();
</script>
</body>
</html>
