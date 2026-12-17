@extends('layouts.blog')

@section('title', $siteTitle . ($siteTagline ? ' — ' . $siteTagline : ''))

@php
$cl = [
    'ja' => [
        'news_articles' => 'お知らせ・記事一覧 →',
        'github_cta' => '⭐ GitHub でソースコードを見る (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 OpenAPI v1 リファレンス',
        'services' => '主な特徴・サービス',
        'news_heading' => 'お知らせ・最新情報 (News)',
        'view_all' => '一覧を見る →',
        'contact_title' => 'ご相談・お問い合わせ',
        'contact_desc' => '製品・サービス・導入・協業・取材に関するお問い合わせはお気軽にどうぞ。',
        'contact_btn' => '📩 お問い合わせフォームへ',
    ],
    'en' => [
        'news_articles' => 'News & Articles →',
        'github_cta' => '⭐ View Source on GitHub (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 OpenAPI v1 Reference',
        'services' => 'Core Pillars & Capabilities',
        'news_heading' => 'Latest News & Articles',
        'view_all' => 'View All →',
        'contact_title' => 'Contact & Inquiries',
        'contact_desc' => 'Questions about deployment, enterprise use, partnerships, or feedback? Reach out anytime.',
        'contact_btn' => '📩 Open Contact Form',
    ],
        'zh-tw' => [
        'news_articles' => '公告與文章列表 →',
        'github_cta' => '⭐ 在 GitHub 查看原始碼 (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 OpenAPI v1 參考文件',
        'services' => '核心特色與服務',
        'news_heading' => '最新動態與文章',
        'view_all' => '查看全部 →',
        'contact_title' => '諮詢與聯絡我們',
        'contact_desc' => '歡迎隨時就產品部署、企業合作、回饋建議與我們聯繫。',
        'contact_btn' => '📩 前往聯絡表單',
    ],
    'zh' => [
        'news_articles' => '公告与文章列表 →',
        'github_cta' => '⭐ 在 GitHub 查看源码 (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 OpenAPI v1 接口文档',
        'services' => '核心特性与服务',
        'news_heading' => '最新动态与文章',
        'view_all' => '查看全部 →',
        'contact_title' => '咨询与联系我们',
        'contact_desc' => '欢迎随时就产品部署、企业合作、反馈建议与我们联系。',
        'contact_btn' => '📩 前往联系表单',
    ],
    'ko' => [
        'news_articles' => '공지·기사 목록 →',
        'github_cta' => '⭐ GitHub에서 소스 코드 보기 (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 OpenAPI v1 레퍼런스',
        'services' => '핵심 기능 및 서비스',
        'news_heading' => '최신 소식 및 기사',
        'view_all' => '전체 보기 →',
        'contact_title' => '상담 및 문의',
        'contact_desc' => '도입·협업·피드백에 관한 문의가 있으시면 언제든지 연락해 주세요.',
        'contact_btn' => '📩 문의 양식 열기',
    ],
    'es' => [
        'news_articles' => 'Noticias y Artículos →',
        'github_cta' => '⭐ Ver código en GitHub (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 Referencia OpenAPI v1',
        'services' => 'Características y Servicios',
        'news_heading' => 'Últimas Noticias y Artículos',
        'view_all' => 'Ver todo →',
        'contact_title' => 'Contacto y Consultas',
        'contact_desc' => '¿Tienes preguntas sobre implementación, uso empresarial o sugerencias? Contáctanos.',
        'contact_btn' => '📩 Ir al formulario de contacto',
    ],
    'fr' => [
        'news_articles' => 'Actualités & Articles →',
        'github_cta' => '⭐ Voir le code sur GitHub (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 Référence OpenAPI v1',
        'services' => 'Fonctionnalités & Services',
        'news_heading' => 'Dernières Actualités & Articles',
        'view_all' => 'Tout voir →',
        'contact_title' => 'Contact & Demandes',
        'contact_desc' => 'Des questions sur le déploiement, les partenariats ou un retour ? Contactez-nous.',
        'contact_btn' => '📩 Ouvrir le formulaire',
    ],
    'de' => [
        'news_articles' => 'News & Artikel →',
        'github_cta' => '⭐ Quellcode auf GitHub ansehen (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 OpenAPI v1 Referenz',
        'services' => 'Kernfunktionen & Services',
        'news_heading' => 'Aktuelle News & Artikel',
        'view_all' => 'Alle ansehen →',
        'contact_title' => 'Kontakt & Anfragen',
        'contact_desc' => 'Fragen zu Einrichtung, Einsatz oder Feedback? Schreiben Sie uns jederzeit.',
        'contact_btn' => '📩 Zum Kontaktformular',
    ],
    'pt' => [
        'news_articles' => 'Notícias e Artigos →',
        'github_cta' => '⭐ Ver código no GitHub (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 Referência OpenAPI v1',
        'services' => 'Recursos e Serviços',
        'news_heading' => 'Últimas Notícias e Artigos',
        'view_all' => 'Ver todos →',
        'contact_title' => 'Contato e Consultas',
        'contact_desc' => 'Dúvidas sobre implantação, parcerias ou sugestões? Fale conosco.',
        'contact_btn' => '📩 Abrir formulário de contato',
    ],
    'it' => [
        'news_articles' => 'Notizie e Articoli →',
        'github_cta' => '⭐ Vedi codice su GitHub (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 Riferimento OpenAPI v1',
        'services' => 'Funzionalità e Servizi',
        'news_heading' => 'Ultime Notizie e Articoli',
        'view_all' => 'Vedi tutto →',
        'contact_title' => 'Contatti e Richieste',
        'contact_desc' => 'Domande su installazione, uso aziendale o suggerimenti? Scrivici quando vuoi.',
        'contact_btn' => '📩 Apri il modulo di contatto',
    ],
    'ru' => [
        'news_articles' => 'Новости и статьи →',
        'github_cta' => '⭐ Исходный код на GitHub (YAP-Tamo/YetAnotherPress)',
        'api_ref' => '📖 Справочник OpenAPI v1',
        'services' => 'Ключевые возможности и сервисы',
        'news_heading' => 'Последние новости и статьи',
        'view_all' => 'Смотреть все →',
        'contact_title' => 'Связаться с нами',
        'contact_desc' => 'Вопросы по установке, внедрению или предложения? Напишите нам в любое время.',
        'contact_btn' => '📩 Открыть форму связи',
    ],
];
$t = $cl[$currentLang ?? 'ja'] ?? $cl['en'];
@endphp

@section('hero')
    <section class="hero" style="background:linear-gradient(135deg, var(--t-surface) 0%, var(--t-surface-alt) 100%);padding:48px 0;">
        <div class="wrap" style="text-align:center;">
            <div class="hero-badge">{{ $corp['company_name'] ?? $siteTitle }}</div>
            <h1 style="max-width:1040px;margin:0 auto 14px;text-wrap:balance;word-break:auto-phrase;">{!! nl2br(e($corp['hero_title'] ?? $siteTitle)) !!}</h1>
            @if(!empty($corp['hero_subtitle']))
                <p style="margin:0 auto 24px;max-width:860px;text-wrap:pretty;word-break:auto-phrase;line-height:1.8;">{!! nl2br(e($corp['hero_subtitle'])) !!}</p>
            @endif
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="{{ ($langPrefix ?? '') . ($corp['hero_cta_url'] ?? '/contact') }}" class="btn-cta">{{ $corp['hero_cta_label'] ?? 'お問い合わせ' }}</a>
                <a href="{{ ($langPrefix ?? '') . '/news' }}" class="cat-pill" style="padding:10px 20px;font-size:0.92rem;">{{ $t['news_articles'] }}</a>
            </div>
        </div>
    @if(in_array(strtolower(request()->getHost()), ['yetanotherpress.net', 'www.yetanotherpress.net'], true))
        <div style="margin-top:16px;display:flex;flex-wrap:wrap;gap:10px;justify-content:center;"><a href="https://github.com/YAP-Tamo/YetAnotherPress" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;border-radius:999px;background:#0f172a;color:#ffffff;font-weight:700;text-decoration:none;border:1px solid #334155;">{{ $t['github_cta'] }}</a><a href="/api/docs" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border-radius:999px;background:rgba(15,118,110,0.12);color:var(--t-primary);font-weight:700;text-decoration:none;border:1px solid var(--t-primary);">{{ $t['api_ref'] }} ↗</a></div>
    @endif
</section>
@endsection

@section('content')

    @if(!empty($corp['services']))
        <section style="margin-bottom:36px;">
            <div class="section-heading">
                <h2>{{ $t['services'] }}</h2>
            </div>
            <div class="posts-grid-3">
                @foreach($corp['services'] as $sv)
                    <div class="card" style="padding:22px;text-align:center;">
                        <div style="font-size:2rem;margin-bottom:10px;">{{ $sv['icon'] ?? '✨' }}</div>
                        <h3 style="font-size:1.05rem;margin-bottom:8px;">{{ $sv['title'] ?? '' }}</h3>
                        <p style="font-size:0.88rem;color:var(--t-muted);">{{ $sv['desc'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section style="margin-bottom:36px;">
        <div class="section-heading">
            <h2>{{ $t['news_heading'] }}</h2>
            <a href="{{ ($langPrefix ?? '') . '/news' }}" style="font-size:0.84rem;font-weight:700;">{{ $t['view_all'] }}</a>
        </div>
        <div class="prose-card" style="padding:12px 20px;">
            @forelse($posts->take(5) as $p)
                <div style="display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--t-border);flex-wrap:wrap;">
                    <span style="font-family:monospace;font-size:0.84rem;color:var(--t-muted);">{{ ($p->published_at ?? $p->created_at)->format('Y.m.d') }}</span>
                    @if($p->category)
                        <span class="badge-cat">{{ $p->category->name }}</span>
                    @endif
                    <a href="{{ ($langPrefix ?? '') . '/post/' . $p->slug }}" style="font-weight:700;color:var(--t-text);flex:1;min-width:200px;">{{ $p->title }}</a>
                </div>
            @empty
                <p style="color:var(--t-muted);padding:10px 0;">{{ ($currentLang ?? 'ja') === 'ja' ? '現在公開中のお知らせはありません。' : 'No published announcements yet.' }}</p>
            @endforelse
        </div>
    </section>

    <section class="prose-card" style="text-align:center;background:var(--t-surface-alt);">
        <h2 style="margin-bottom:8px;font-size:1.25rem;">{{ $t['contact_title'] }}</h2>
        <p style="color:var(--t-muted);font-size:0.9rem;margin-bottom:16px;">{{ $t['contact_desc'] }}</p>
        <a href="{{ ($langPrefix ?? '') . '/contact' }}" class="btn-cta">{{ $t['contact_btn'] }}</a>
    </section>
@endsection
