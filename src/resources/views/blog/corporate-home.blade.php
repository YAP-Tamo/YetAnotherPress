@extends('layouts.blog')

@section('title', $siteTitle . ($siteTagline ? ' — ' . $siteTagline : ''))

@php
$cl = [
    'ja' => [
        'oss_badge' => 'OPEN SOURCE · 100% 無償',
        'oss_banner' => 'YetAnotherPress は MITライセンスのオープンソースソフトウェアです。個人利用・商用利用・企業導入すべて完全無償（¥0・月額課金なし）で自由にお使いいただけます。',
        'oss_pills' => ['✨ 完全無償（¥0 / ライセンス料なし）', '🔓 オープンソース（MITライセンス）', '🏢 個人・商用・受託制作すべてOK'],
        'news_articles' => 'お知らせ・記事一覧 →',
        'demos_cta' => '🎨 3業種ライブデモを見る',
        'brochure_cta' => '📄 パンフレットPDF無料ダウンロード',
        'demos_heading' => '🎨 業種別ライブデモ ＆ 無料テンプレート',
        'demos_sub' => 'ブログだけでなく、医院・美容院・飲食店などの本格的な店舗サイトもそのまま実現。テンプレートパック（.yap-pack.zip）を管理画面から1クリックで導入できます。',
        'demos_live_btn' => '🌐 ライブデモ ↗',
        'demos_dl_btn' => '📦 無料DL',
        'demos_guide_link' => '📖 インポート手順・3業種テンプレート紹介記事を読む →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 医院・クリニック｜白基調', 'title' => '医院・クリニック向けサイト', 'desc' => '清潔感のある白基調デザイン。診療時間表・アクセス地図・24時間Web診療予約・お知らせ記事一式を同梱。'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ 美容院・サロン｜淡ピンク', 'title' => '女性向け美容院・サロンサイト', 'desc' => '淡いピンク基調の上品なデザイン。メニュー料金表・お客様の声・営業時間・地図・Web予約枠を同梱。'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 飲食店・ナイトバー｜濃茶シック', 'title' => 'ナイトバー・飲食店向けサイト', 'desc' => '濃い茶系統のシックなデザイン。ドリンク＆フードメニュー・常連客コメント・地図・お席予約枠を同梱。'],
        ],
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
        'demos_cta' => '🎨 View 3 Live Demos',
        'brochure_cta' => '📄 Download Proposal Brochures (PDF)',
        'demos_heading' => '🎨 Industry Live Demos & Free Templates',
        'demos_sub' => 'Not just for blogs—build polished clinic, salon, and bar/restaurant websites out of the box. Import any free .yap-pack.zip template in one click.',
        'demos_live_btn' => '🌐 Live Demo ↗',
        'demos_dl_btn' => '📦 Free Pack',
        'demos_guide_link' => '📖 Read the 3-industry templates & 1-click import guide →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 Clinic · Clean White', 'title' => 'Medical Clinic Template', 'desc' => 'Crisp white-toned layout with consultation hours, access map, 24/7 online booking slots, and clinic notices.'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ Hair Salon · Soft Pink', 'title' => 'Hair & Beauty Salon Template', 'desc' => 'Soft pink-toned design featuring service price tables, customer reviews, hours, map, and online booking.'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 Night Bar · Deep Brown', 'title' => 'Night Bar & Dining Template', 'desc' => 'Chic dark-brown lounge aesthetic with whisky/cocktail menus, regulars’ reviews, map, and table reservations.'],
        ],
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
        'demos_cta' => '🎨 查看3種行業即時展示',
        'brochure_cta' => '📄 免費下載提案手冊 PDF（11語）',
        'demos_heading' => '🎨 行業即時展示與免費範本包',
        'demos_sub' => '不只是部落格——診所、美髮沙龍與餐飲酒吧網站也能原樣打造。從後台即可一鍵匯入免費 .yap-pack.zip 範本。',
        'demos_live_btn' => '🌐 即時展示 ↗',
        'demos_dl_btn' => '📦 免費下載',
        'demos_guide_link' => '📖 閱讀3行業範本與一鍵匯入指南 →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 診所｜純白清爽風', 'title' => '醫療診所專用範本', 'desc' => '潔淨純白設計，內含門診時間表、交通地圖、24小時線上預約與院方公告。'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ 美髮沙龍｜柔和粉', 'title' => '女性美髮沙龍範本', 'desc' => '柔粉典雅風格，內含價目表、顧客評價、營業時間、地圖與線上預約。'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 餐飲酒吧｜深棕質感', 'title' => '質感酒吧與餐飲範本', 'desc' => '沉穩深棕風格，內含威士忌與調酒菜單、常客評論、地圖與訂位功能。'],
        ],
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
        'demos_cta' => '🎨 查看3种行业在线演示',
        'brochure_cta' => '📄 免费下载提案宣传册 PDF（11语）',
        'demos_heading' => '🎨 行业在线演示与免费模板包',
        'demos_sub' => '不只是博客——诊所、美发沙龙和餐饮酒吧官网也能开箱即用。管理后台一键导入免费 .yap-pack.zip 模板包。',
        'demos_live_btn' => '🌐 在线演示 ↗',
        'demos_dl_btn' => '📦 免费下载',
        'demos_guide_link' => '📖 阅读3行业模板与一键导入指南 →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 诊所｜洁净白', 'title' => '医疗诊所官网模板', 'desc' => '清爽白色基调，内置门诊时间表、交通地图、24小时在线预约与公告文章。'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ 美发沙龙｜柔粉风', 'title' => '女性美发沙龙模板', 'desc' => '淡雅粉色风格，内置服务价目表、顾客评价、营业时间、地图与在线预约。'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 夜间酒吧｜深棕风', 'title' => '质感酒吧与餐饮模板', 'desc' => '深棕雅致设计，内置酒水餐单、常客点评、交通地图与座位在线预订。'],
        ],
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
        'demos_cta' => '🎨 3개 업종 라이브 데모',
        'brochure_cta' => '📄 제안 브로슈어 PDF 무료 다운로드',
        'demos_heading' => '🎨 업종별 라이브 데모 및 무료 템플릿',
        'demos_sub' => '블로그뿐만 아니라 병원·미용실·바/레스토랑 웹사이트도 그대로 구현. 관리자 화면에서 무료 .yap-pack.zip을 원클릭으로 가져올 수 있습니다.',
        'demos_live_btn' => '🌐 라이브 데모 ↗',
        'demos_dl_btn' => '📦 무료 DL',
        'demos_guide_link' => '📖 3개 업종 템플릿 및 가져오기 가이드 보기 →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 병원·클리닉｜화이트', 'title' => '병원·클리닉 템플릿', 'desc' => '깔끔한 화이트 톤 디자인. 진료시간표·지도·24시간 온라인 예약·공지사항 포함.'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ 미용실｜파스텔 핑크', 'title' => '여성 미용실·살롱 템플릿', 'desc' => '부드러운 핑크 톤 디자인. 시술 요금표·고객 후기·영업시간·지도·예약 기능 포함.'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 나이트바｜딥 브라운', 'title' => '나이트바·다이닝 템플릿', 'desc' => '고급스러운 딥 브라운 디자인. 주류·푸드 메뉴·단골 후기·지도·좌석 예약 포함.'],
        ],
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
        'demos_cta' => '🎨 Ver 3 Demos en Vivo',
        'brochure_cta' => '📄 Descargar Folletos PDF Gratis',
        'demos_heading' => '🎨 Demos en Vivo y Plantillas Gratuitas',
        'demos_sub' => 'No solo blogs: crea sitios de clínicas, salones y bares listos para producción. Importa cualquier paquete .yap-pack.zip en un clic.',
        'demos_live_btn' => '🌐 Demo en Vivo ↗',
        'demos_dl_btn' => '📦 Pack Gratis',
        'demos_guide_link' => '📖 Leer guía de plantillas e importación en 1 clic →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 Clínica · Blanco', 'title' => 'Plantilla de Clínica Médica', 'desc' => 'Diseño blanco limpio con horarios de consulta, mapa, reservas 24/7 y avisos.'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ Salón · Rosa Suave', 'title' => 'Plantilla de Salón de Belleza', 'desc' => 'Estilo rosa suave con tarifas, reseñas, horarios, mapa y reservas en línea.'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 Night Bar · Marrón', 'title' => 'Plantilla de Bar y Lounge', 'desc' => 'Estética elegante marrón oscuro con carta de bebidas, opiniones, mapa y reservas.'],
        ],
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
        'demos_cta' => '🎨 Voir les 3 Démos',
        'brochure_cta' => '📄 Télécharger les Brochures PDF',
        'demos_heading' => '🎨 Démos en Direct & Modèles Gratuits',
        'demos_sub' => 'Bien plus qu’un blog : créez des sites de clinique, salon ou bar/restaurant prêts à l’emploi. Importez tout pack .yap-pack.zip en un clic.',
        'demos_live_btn' => '🌐 Démo Live ↗',
        'demos_dl_btn' => '📦 Pack Gratuit',
        'demos_guide_link' => '📖 Lire le guide des modèles et de l’import en 1 clic →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 Clinique · Blanc Pur', 'title' => 'Modèle Clinique Médicale', 'desc' => 'Design blanc épuré avec horaires, carte d’accès, réservation 24h/24 et annonces.'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ Salon · Rose Pastel', 'title' => 'Modèle Salon de Coiffure', 'desc' => 'Palette rose doux avec tarifs, avis clients, horaires, carte et réservation en ligne.'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 Bar · Brun Chic', 'title' => 'Modèle Bar & Lounge', 'desc' => 'Style brun foncé élégant avec carte des cocktails, avis d’habitués, carte et réservations.'],
        ],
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
        'demos_cta' => '🎨 3 Live-Demos ansehen',
        'brochure_cta' => '📄 Broschüren-PDF kostenlos laden',
        'demos_heading' => '🎨 Branchen-Live-Demos & Gratis-Vorlagen',
        'demos_sub' => 'Nicht nur für Blogs: Erstellen Sie professionelle Klinik-, Salon- und Bar-Websites. Jedes kostenlose .yap-pack.zip lässt sich per 1 Klick importieren.',
        'demos_live_btn' => '🌐 Live-Demo ↗',
        'demos_dl_btn' => '📦 Gratis-Pack',
        'demos_guide_link' => '📖 Anleitung zu den 3 Vorlagen & 1-Klick-Import lesen →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 Klinik · Reinweiß', 'title' => 'Arztpraxis- & Klinik-Vorlage', 'desc' => 'Klares weißes Design mit Sprechzeiten, Karte, 24/7-Online-Terminbuchung und Hinweisen.'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ Salon · Zartrosa', 'title' => 'Friseur- & Beauty-Salon-Vorlage', 'desc' => 'Sanftes Rosa mit Preisliste, Kundenstimmen, Öffnungszeiten, Karte und Buchung.'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 Night Bar · Dunkelbraun', 'title' => 'Night-Bar- & Gastro-Vorlage', 'desc' => 'Edler Dunkelbraun-Look mit Getränkekarte, Stammgast-Stimmen, Karte und Tischreservierung.'],
        ],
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
        'demos_cta' => '🎨 Ver 3 Demos ao Vivo',
        'brochure_cta' => '📄 Baixar Folhetos PDF Grátis',
        'demos_heading' => '🎨 Demos ao Vivo e Modelos Gratuitos',
        'demos_sub' => 'Não apenas blogs: crie sites de clínicas, salões e bares prontos para uso. Importe qualquer pacote .yap-pack.zip com 1 clique.',
        'demos_live_btn' => '🌐 Demo ao Vivo ↗',
        'demos_dl_btn' => '📦 Baixar Grátis',
        'demos_guide_link' => '📖 Ler guia dos 3 modelos e importação em 1 clique →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 Clínica · Branco', 'title' => 'Modelo para Clínica Médica', 'desc' => 'Visual branco limpo com horários, mapa, agendamento online 24h e avisos.'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ Salão · Rosa Suave', 'title' => 'Modelo para Salão de Beleza', 'desc' => 'Tons rosa suaves com tabela de preços, avaliações, horários, mapa e agenda online.'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 Night Bar · Marrom', 'title' => 'Modelo para Bar e Lounge', 'desc' => 'Estilo marrom escuro sofisticado com cardápio de drinks, depoimentos, mapa e reservas.'],
        ],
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
        'demos_cta' => '🎨 Vedi 3 Demo Live',
        'brochure_cta' => '📄 Scarica Brochure PDF Gratis',
        'demos_heading' => '🎨 Demo Live e Template Gratuiti',
        'demos_sub' => 'Non solo blog: crea siti per cliniche, saloni e locali pronti all’uso. Importa qualsiasi pacchetto .yap-pack.zip in un clic.',
        'demos_live_btn' => '🌐 Demo Live ↗',
        'demos_dl_btn' => '📦 Pack Gratis',
        'demos_guide_link' => '📖 Leggi la guida ai 3 template e importazione in 1 clic →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 Clinica · Bianco', 'title' => 'Template Clinica Medica', 'desc' => 'Design bianco pulito con orari di visita, mappa, prenotazioni online 24/7 e avvisi.'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ Salone · Rosa Pastello', 'title' => 'Template Salone di Bellezza', 'desc' => 'Design rosa delicato con listino prezzi, recensioni, orari, mappa e prenotazioni.'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 Night Bar · Marrone', 'title' => 'Template Bar & Lounge', 'desc' => 'Stile marrone scuro elegante con menu cocktail, recensioni, mappa e prenotazione tavoli.'],
        ],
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
        'demos_cta' => '🎨 Смотреть 3 демо-сайта',
        'brochure_cta' => '📄 Скачать брошюры PDF бесплатно',
        'demos_heading' => '🎨 Отраслевые демо-сайты и бесплатные шаблоны',
        'demos_sub' => 'Не только блоги: запускайте сайты клиник, салонов и баров из коробки. Импортируйте любой пакет .yap-pack.zip в 1 клик.',
        'demos_live_btn' => '🌐 Демо ↗',
        'demos_dl_btn' => '📦 Скачать',
        'demos_guide_link' => '📖 Подробнее о 3 шаблонах и импорте в 1 клик →',
        'demo_cards' => [
            ['host' => 'https://demo-clinic.yetanotherpress.net', 'img' => '/images/demos/demo-clinic.jpg', 'dl' => 'dl-template-clinic-jp', 'accent' => '#0284c7', 'badge' => '🏥 Клиника · Белый стиль', 'title' => 'Шаблон для клиники', 'desc' => 'Чистый белый дизайн: расписание приёма, карта, онлайн-запись 24/7 и объявления.'],
            ['host' => 'https://demo-salon.yetanotherpress.net', 'img' => '/images/demos/demo-salon.jpg', 'dl' => 'dl-template-hairsalon-jp', 'accent' => '#db2777', 'badge' => '💇‍♀️ Салон · Нежно-розовый', 'title' => 'Шаблон салона красоты', 'desc' => 'Нежно-розовый стиль: прайс-лист, отзывы клиентов, часы работы, карта и запись.'],
            ['host' => 'https://demo-bar.yetanotherpress.net', 'img' => '/images/demos/demo-bar.jpg', 'dl' => 'dl-template-nightbar-jp', 'accent' => '#92400e', 'badge' => '🍸 Бар · Тёмно-коричневый', 'title' => 'Шаблон ночного бара', 'desc' => 'Шикарный тёмно-коричневый дизайн: барная карта, отзывы гостей, карта и бронь столиков.'],
        ],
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
                    <a href="#industry-templates" class="btn-cta" style="background:linear-gradient(135deg,#0284c7,#2563eb);">{{ $t['demos_cta'] }}</a>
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

    @if($isOfficialSite && !empty($t['demo_cards']))
        <section id="industry-templates" style="margin-bottom:40px;scroll-margin-top:84px;">
            <div class="section-heading" style="margin-bottom:8px;">
                <h2>{{ $t['demos_heading'] }}</h2>
                <a href="{{ ($langPrefix ?? '') . '/downloads' }}" style="font-size:0.84rem;font-weight:700;">{{ $t['view_all'] }}</a>
            </div>
            <p style="color:var(--t-muted);font-size:0.92rem;margin:0 0 18px;line-height:1.65;">{{ $t['demos_sub'] }}</p>
            <div class="posts-grid-3">
                @foreach($t['demo_cards'] as $dc)
                    <article class="card" style="display:flex;flex-direction:column;overflow:hidden;border-top:4px solid {{ $dc['accent'] }};">
                        <a href="{{ $dc['host'] . ($langPrefix ?? '') }}" target="_blank" rel="noopener noreferrer" style="display:block;position:relative;overflow:hidden;background:#0f172a;aspect-ratio:16/9;">
                            <img src="{{ $dc['img'] }}" alt="{{ $dc['title'] }}" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover;display:block;">
                            <span style="position:absolute;left:10px;bottom:10px;background:rgba(15,23,42,0.86);color:#ffffff;font-size:0.74rem;font-weight:700;padding:4px 10px;border-radius:999px;backdrop-filter:blur(4px);">{{ $dc['badge'] }}</span>
                        </a>
                        <div style="padding:18px;display:flex;flex-direction:column;flex:1;">
                            <h3 style="font-size:1.04rem;margin:0 0 8px;">{{ $dc['title'] }}</h3>
                            <p style="font-size:0.86rem;color:var(--t-muted);line-height:1.6;margin:0 0 16px;flex:1;">{{ $dc['desc'] }}</p>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <a href="{{ $dc['host'] . ($langPrefix ?? '') }}" target="_blank" rel="noopener noreferrer" class="btn-cta" style="flex:1;text-align:center;padding:8px 12px;font-size:0.82rem;background:{{ $dc['accent'] }};color:#ffffff;">{{ $t['demos_live_btn'] }}</a>
                                <a href="{{ ($langPrefix ?? '') . '/downloads#' . $dc['dl'] }}" class="cat-pill" style="padding:8px 12px;font-size:0.82rem;font-weight:700;text-align:center;">{{ $t['demos_dl_btn'] }}</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div style="text-align:right;margin-top:12px;">
                <a href="{{ ($langPrefix ?? '') . '/post/site-export-import-and-industry-templates' }}" style="font-size:0.86rem;font-weight:700;">{{ $t['demos_guide_link'] }}</a>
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
                    @if($p->is_pinned)
                        <span class="badge-pin" style="padding:2px 8px;font-size:0.7rem;">📌 {{ $ui['pinned'] ?? 'Pinned' }}</span>
                    @endif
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
