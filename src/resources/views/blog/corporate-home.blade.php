@extends('layouts.blog')

@section('title', $siteTitle . ($siteTagline ? ' — ' . $siteTagline : ''))

@php
$cl = [
    'ja' => [
        'oss_badge' => 'OPEN SOURCE · 100% 無償',
        'oss_banner' => 'YetAnotherPress は MITライセンスのオープンソースソフトウェアです。個人利用・商用利用・企業導入すべて完全無償（¥0・月額課金なし）で自由にお使いいただけます。',
        'oss_pills' => ['✨ 完全無償（¥0 / ライセンス料なし）', '🔓 オープンソース（MITライセンス）', '🏢 個人・商用・受託制作すべてOK'],
        'news_articles' => 'お知らせ・記事一覧 →',
        'brochure_cta' => '📄 パンフレットPDF無料ダウンロード',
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
        'oss_badge' => 'OPEN SOURCE · 100% FREE',
        'oss_banner' => 'YetAnotherPress is free, open-source software (MIT License). Free forever ($0, no subscriptions or license fees) for personal, commercial, and enterprise use.',
        'oss_pills' => ['✨ 100% Free ($0 / No License Fees)', '🔓 Open Source (MIT License)', '🏢 Personal, Commercial & Agency Use OK'],
        'news_articles' => 'News & Articles →',
        'brochure_cta' => '📄 Download Proposal Brochures (PDF)',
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
        'oss_badge' => '開源免費 · 100% 無償',
        'oss_banner' => 'YetAnotherPress 是採用 MIT 授權的完全免費開源軟體。個人使用、商業用途與企業導入皆完全免費（無月費、無授權費）。',
        'oss_pills' => ['✨ 完全免費（0元 / 無授權費）', '🔓 開源軟體（MIT 授權）', '🏢 個人、商用與接案皆可自由使用'],
        'news_articles' => '公告與文章列表 →',
        'brochure_cta' => '📄 免費下載提案手冊 PDF（11語）',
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
        'oss_badge' => '开源免费 · 100% 免费',
        'oss_banner' => 'YetAnotherPress 是采用 MIT 协议的完全免费开源软件。个人使用、商业用途和企业部署均完全免费（0元、无订阅费、无授权费）。',
        'oss_pills' => ['✨ 完全免费（0元 / 无授权费）', '🔓 开源软件（MIT 协议）', '🏢 个人、商用、建站外包均可自由使用'],
        'news_articles' => '公告与文章列表 →',
        'brochure_cta' => '📄 免费下载提案宣传册 PDF（11语）',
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
        'oss_badge' => '오픈소스 · 100% 무료',
        'oss_banner' => 'YetAnotherPress는 MIT 라이선스의 완전 무료 오픈소스 소프트웨어입니다. 개인·상업적·기업 도입 모두 비용 없이(무료·구독료 없음) 자유롭게 사용할 수 있습니다.',
        'oss_pills' => ['✨ 완전 무료 (0원 / 라이선스 비용 없음)', '🔓 오픈소스 (MIT 라이선스)', '🏢 개인·상업·에이전시 이용 가능'],
        'news_articles' => '공지·기사 목록 →',
        'brochure_cta' => '📄 제안 브로슈어 PDF 무료 다운로드',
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
        'oss_badge' => 'CÓDIGO ABIERTO · 100% GRATIS',
        'oss_banner' => 'YetAnotherPress es software libre y de código abierto (Licencia MIT). Completamente gratuito ($0, sin suscripciones ni licencias) para uso personal, comercial y empresarial.',
        'oss_pills' => ['✨ 100% Gratis ($0 / Sin licencias)', '🔓 Código Abierto (Licencia MIT)', '🏢 Uso personal, comercial y agencias'],
        'news_articles' => 'Noticias y Artículos →',
        'brochure_cta' => '📄 Descargar Folletos PDF Gratis',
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
        'oss_badge' => 'OPEN SOURCE · 100% GRATUIT',
        'oss_banner' => 'YetAnotherPress est un logiciel libre et open source (Licence MIT). Entièrement gratuit (0 €, sans abonnement ni frais de licence) pour un usage personnel, commercial et en entreprise.',
        'oss_pills' => ['✨ 100% Gratuit (0 € / Sans licence)', '🔓 Open Source (Licence MIT)', '🏢 Usage personnel, commercial et agences'],
        'news_articles' => 'Actualités & Articles →',
        'brochure_cta' => '📄 Télécharger les Brochures PDF',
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
        'oss_badge' => 'OPEN SOURCE · 100% KOSTENLOS',
        'oss_banner' => 'YetAnotherPress ist kostenlose Open-Source-Software (MIT-Lizenz). Dauerhaft kostenlos (0 €, keine Abo- oder Lizenzgebühren) für private, kommerzielle und Unternehmensprojekte.',
        'oss_pills' => ['✨ 100% Kostenlos (0 € / Keine Lizenzgebühr)', '🔓 Open Source (MIT-Lizenz)', '🏢 Privat, kommerziell & Agenturen'],
        'news_articles' => 'News & Artikel →',
        'brochure_cta' => '📄 Broschüren-PDF kostenlos laden',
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
        'oss_badge' => 'CÓDIGO ABERTO · 100% GRATUITO',
        'oss_banner' => 'YetAnotherPress é software livre e de código aberto (Licença MIT). Totalmente gratuito (R$ 0, sem mensalidades ou licenças) para uso pessoal, comercial e empresarial.',
        'oss_pills' => ['✨ 100% Gratuito (Sem taxa de licença)', '🔓 Código Aberto (Licença MIT)', '🏢 Uso pessoal, comercial e agências'],
        'news_articles' => 'Notícias e Artigos →',
        'brochure_cta' => '📄 Baixar Folhetos PDF Grátis',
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
        'oss_badge' => 'OPEN SOURCE · 100% GRATUITO',
        'oss_banner' => 'YetAnotherPress è un software open source gratuito (Licenza MIT). Completamente gratuito (0 €, senza abbonamenti o costi di licenza) per uso personale, commerciale e aziendale.',
        'oss_pills' => ['✨ 100% Gratuito (0 € / Nessuna licenza)', '🔓 Open Source (Licenza MIT)', '🏢 Uso personale, commerciale e agenzie'],
        'news_articles' => 'Notizie e Articoli →',
        'brochure_cta' => '📄 Scarica Brochure PDF Gratis',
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
        'oss_badge' => 'OPEN SOURCE · 100% БЕСПЛАТНО',
        'oss_banner' => 'YetAnotherPress — бесплатное ПО с открытым исходным кодом (лицензия MIT). Полностью бесплатно (0 ₽, без подписок и лицензионных сборов) для личного и коммерческого использования.',
        'oss_pills' => ['✨ 100% Бесплатно (без лицензий)', '🔓 Open Source (Лицензия MIT)', '🏢 Для личных и коммерческих проектов'],
        'news_articles' => 'Новости и статьи →',
        'brochure_cta' => '📄 Скачать брошюры PDF бесплатно',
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
$isOfficialSite = in_array(strtolower(request()->getHost()), ['yetanotherpress.net', 'www.yetanotherpress.net'], true);
@endphp

@section('hero')
    @if($isOfficialSite)
        <div role="note" style="background:linear-gradient(90deg,#065f46 0%,#0f766e 50%,#047857 100%);color:#ffffff;padding:11px 16px;text-align:center;font-size:0.9rem;line-height:1.55;border-bottom:1px solid rgba(255,255,255,0.18);">
            <div class="wrap" style="display:flex;align-items:center;justify-content:center;gap:10px;flex-wrap:wrap;">
                <span style="display:inline-block;background:#ffffff;color:#065f46;font-weight:800;font-size:0.74rem;letter-spacing:0.05em;padding:3px 10px;border-radius:999px;white-space:nowrap;">{{ $t['oss_badge'] }}</span>
                <span style="font-weight:600;">{{ $t['oss_banner'] }}</span>
                <a href="https://github.com/YAP-Tamo/YetAnotherPress" target="_blank" rel="noopener noreferrer" style="color:#ecfdf5;font-weight:800;text-decoration:underline;white-space:nowrap;">GitHub ↗</a>
            </div>
        </div>
    @endif
    <section class="hero" style="background:linear-gradient(135deg, var(--t-surface) 0%, var(--t-surface-alt) 100%);padding:44px 0 48px;">
        <div class="wrap" style="text-align:center;">
            <div class="hero-badge">{{ $corp['company_name'] ?? $siteTitle }}</div>
            @if($isOfficialSite)
                <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin:10px auto 14px;">
                    @foreach($t['oss_pills'] as $pill)
                        <span style="display:inline-flex;align-items:center;padding:5px 13px;border-radius:999px;background:rgba(15,118,110,0.12);color:#0f766e;border:1px solid rgba(15,118,110,0.32);font-size:0.82rem;font-weight:700;">{{ $pill }}</span>
                    @endforeach
                </div>
            @endif
            <h1 style="max-width:1040px;margin:0 auto 14px;text-wrap:balance;word-break:auto-phrase;">{!! nl2br(e($corp['hero_title'] ?? $siteTitle)) !!}</h1>
            @if(!empty($corp['hero_subtitle']))
                <p style="margin:0 auto 24px;max-width:860px;text-wrap:pretty;word-break:auto-phrase;line-height:1.8;">{!! nl2br(e($corp['hero_subtitle'])) !!}</p>
            @endif
            <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                <a href="{{ ($langPrefix ?? '') . ($corp['hero_cta_url'] ?? '/contact') }}" class="btn-cta">{{ $corp['hero_cta_label'] ?? 'お問い合わせ' }}</a>
                @if($isOfficialSite)
                    <a href="{{ ($langPrefix ?? '') . '/post/agency-client-proposal-brochure-11lang' }}" class="btn-cta" style="background:linear-gradient(135deg,#0f766e,#0d9488);">{{ $t['brochure_cta'] }}</a>
                @endif
                <a href="{{ ($langPrefix ?? '') . '/news' }}" class="cat-pill" style="padding:10px 20px;font-size:0.92rem;">{{ $t['news_articles'] }}</a>
            </div>
        </div>
    @if($isOfficialSite)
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
                <div style="display:flex;gap:14px;align-items:baseline;padding:12px 0;border-bottom:1px solid var(--t-border);flex-wrap:wrap;">
                    <span style="font-size:0.8rem;color:var(--t-muted);min-width:96px;font-variant-numeric:tabular-nums;">{{ optional($p->published_at ?? $p->created_at)->copy()->timezone($displayTz ?? \App\Services\TranslationService::timezoneFor($currentLang ?? 'ja'))->format('Y-m-d') }}</span>
                    @if($p->category)
                        <span class="cat-pill" style="padding:2px 9px;font-size:0.72rem;">{{ $p->category->name }}</span>
                    @endif
                    <a href="{{ ($langPrefix ?? '') . '/post/' . $p->slug }}" style="font-weight:700;color:var(--t-text);flex:1;min-width:200px;">{{ $p->title }}</a>
                </div>
            @empty
                <p style="color:var(--t-muted);padding:16px 0;">{{ $ui['no_posts'] ?? '記事がありません。' }}</p>
            @endforelse
        </div>
    </section>

    <section class="prose-card" style="text-align:center;padding:32px;background:var(--t-surface-alt);">
        <h2 style="font-size:1.3rem;margin-bottom:8px;">{{ $t['contact_title'] }}</h2>
        <p style="color:var(--t-muted);margin-bottom:18px;font-size:0.92rem;">{{ $t['contact_desc'] }}</p>
        <a href="{{ ($langPrefix ?? '') . '/contact' }}" class="btn-cta">{{ $t['contact_btn'] }}</a>
    </section>
@endsection
