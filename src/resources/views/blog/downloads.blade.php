@extends('layouts.blog')

@section('title', ($ui['downloads'] ?? 'Downloads') . ' — ' . $siteTitle)

@php
$dlUiAll = [
    'ja' => ['gh_title' => '⭐ GitHub 公式リポジトリで無料公開中！', 'gh_sub' => 'ソースコード・Docker構築一式・公式書籍PDF・Issue報告は GitHub へ', 'gh_btn' => 'GitHub を開く ↗', 'dl_count' => 'DL数:', 'updated' => '更新:', 'dl_btn' => 'ダウンロード', 'cats' => ['本体リリース' => '本体リリース', '公式書籍PDF' => '公式書籍PDF']],
    'en' => ['gh_title' => '⭐ Free & Open Source on GitHub!', 'gh_sub' => 'Source code, Docker Compose stack, official PDF books, and issue tracker on GitHub.', 'gh_btn' => 'Open GitHub ↗', 'dl_count' => 'Downloads:', 'updated' => 'Updated:', 'dl_btn' => 'Download', 'cats' => ['本体リリース' => 'Core Release', '公式書籍PDF' => 'Official PDF Book']],
    'zh-tw' => ['gh_title' => '⭐ 已在 GitHub 免費開源發布！', 'gh_sub' => '原始碼、Docker 部署包、官方 PDF 書籍與問題回報皆在 GitHub。', 'gh_btn' => '開啟 GitHub ↗', 'dl_count' => '下載次數:', 'updated' => '更新:', 'dl_btn' => '立即下載', 'cats' => ['本体リリース' => '核心發布', '公式書籍PDF' => '官方PDF書籍']],
    'zh' => ['gh_title' => '⭐ 已在 GitHub 免费开源发布！', 'gh_sub' => '源码、Docker 部署包、官方 PDF 书籍与问题反馈均在 GitHub。', 'gh_btn' => '打开 GitHub ↗', 'dl_count' => '下载量:', 'updated' => '更新:', 'dl_btn' => '立即下载', 'cats' => ['本体リリース' => '核心发布', '公式書籍PDF' => '官方PDF书籍']],
    'ko' => ['gh_title' => '⭐ GitHub 공식 저장소에서 무료 공개 중!', 'gh_sub' => '소스 코드, Docker 패키지, 공식 PDF 도서 및 이슈 제보는 GitHub에서 확인하세요.', 'gh_btn' => 'GitHub 열기 ↗', 'dl_count' => '다운로드:', 'updated' => '업데이트:', 'dl_btn' => '다운로드', 'cats' => ['本体リリース' => '코어 릴리스', '公式書籍PDF' => '공식 PDF 도서']],
    'es' => ['gh_title' => '⭐ ¡Código abierto y gratis en GitHub!', 'gh_sub' => 'Código fuente, paquete Docker, libros PDF oficiales e incidencias en GitHub.', 'gh_btn' => 'Abrir GitHub ↗', 'dl_count' => 'Descargas:', 'updated' => 'Actualizado:', 'dl_btn' => 'Descargar', 'cats' => ['本体リリース' => 'Versión Core', '公式書籍PDF' => 'Libro PDF Oficial']],
    'fr' => ['gh_title' => '⭐ Gratuit et Open Source sur GitHub !', 'gh_sub' => 'Code source, pack Docker, livres PDF officiels et tickets sur GitHub.', 'gh_btn' => 'Ouvrir GitHub ↗', 'dl_count' => 'Téléchargements:', 'updated' => 'Mis à jour:', 'dl_btn' => 'Télécharger', 'cats' => ['本体リリース' => 'Version Core', '公式書籍PDF' => 'Livre PDF Officiel']],
    'de' => ['gh_title' => '⭐ Kostenlos & Open Source auf GitHub!', 'gh_sub' => 'Quellcode, Docker-Paket, offizielle PDF-Bücher und Issues auf GitHub.', 'gh_btn' => 'GitHub öffnen ↗', 'dl_count' => 'Downloads:', 'updated' => 'Aktualisiert:', 'dl_btn' => 'Herunterladen', 'cats' => ['本体リリース' => 'Core-Release', '公式書籍PDF' => 'Offizielles PDF-Buch']],
    'pt' => ['gh_title' => '⭐ Grátis e Open Source no GitHub!', 'gh_sub' => 'Código-fonte, pacote Docker, livros PDF oficiais e issues no GitHub.', 'gh_btn' => 'Abrir GitHub ↗', 'dl_count' => 'Downloads:', 'updated' => 'Atualizado:', 'dl_btn' => 'Baixar', 'cats' => ['本体リリース' => 'Lançamento Core', '公式書籍PDF' => 'Livro PDF Oficial']],
    'it' => ['gh_title' => '⭐ Gratuito e Open Source su GitHub!', 'gh_sub' => 'Codice sorgente, pacchetto Docker, libri PDF ufficiali e segnalazioni su GitHub.', 'gh_btn' => 'Apri GitHub ↗', 'dl_count' => 'Download:', 'updated' => 'Aggiornato:', 'dl_btn' => 'Scarica', 'cats' => ['本体リリース' => 'Rilascio Core', '公式書籍PDF' => 'Libro PDF Ufficiale']],
    'ru' => ['gh_title' => '⭐ Бесплатно и с открытым кодом на GitHub!', 'gh_sub' => 'Исходный код, Docker-пакет, официальные PDF-книги и баг-трекер на GitHub.', 'gh_btn' => 'Открыть GitHub ↗', 'dl_count' => 'Загрузок:', 'updated' => 'Обновлено:', 'dl_btn' => 'Скачать', 'cats' => ['本体リリース' => 'Основной релиз', '公式書籍PDF' => 'Официальная PDF-книга']],
];
$du = $dlUiAll[$currentLang ?? 'ja'] ?? $dlUiAll['en'];
@endphp

@section('content')
    <div style="margin-bottom:24px;">
        <h1 style="font-size:calc(1.6rem * var(--t-heading-scale));margin-bottom:6px;">{{ $ui['downloads'] ?? 'Downloads' }}</h1>
        <p style="color:var(--t-muted);font-size:0.92rem;">
            {{ $currentLang === "ja" ? "ソフトウェア・公式ドキュメント・配布資料をダウンロードできます。すべてのファイルに SHA-256 チェックサムを付与しています。" : "Download official packages, documentation, and resources. Every file includes a SHA-256 checksum." }}
        </p>
    </div>

    @if(in_array(strtolower(request()->getHost()), ['yetanotherpress.net', 'www.yetanotherpress.net'], true))
        <div style="margin-bottom:18px;padding:14px 18px;border-radius:10px;background:#0f172a;color:#f8fafc;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;"><div><strong style="color:#5eead4;">{{ $du['gh_title'] }}</strong><div style="font-size:0.84rem;color:#cbd5e1;">{{ $du['gh_sub'] }}</div></div><a href="https://github.com/YAP-Tamo/YetAnotherPress" target="_blank" rel="noopener" style="padding:8px 16px;border-radius:8px;background:#2ee5a8;color:#07130f;font-weight:800;text-decoration:none;font-size:0.88rem;">{{ $du['gh_btn'] }}</a></div>
        @php $yapVer = 'v' . \App\Services\UpdateCheckService::currentVersion(); @endphp
        <div id="yap-beta-notice" style="margin-bottom:20px;padding:14px 18px;border-radius:10px;border:1px solid #f59e0b;background:rgba(245,158,11,0.10);font-size:0.88rem;line-height:1.65;">
            @if($currentLang === 'ja')
                <strong>⚠️ パブリックβ版（{{ $yapVer }}）に関するご案内：</strong><br>
                YetAnotherPress は正式版 v1.0.0 に向けて改善を続けているパブリックβ版です。公開サイト・管理画面ともに全11か国語へ完全対応し、公開時の自動翻訳・内蔵アクセス解析・6層防御チャット＆読者投稿スキャナ・管理画面IP許可リスト＆デコイ罠自動WAFも標準搭載しています。不具合のご報告やご要望は <a href="/contact" style="text-decoration:underline;font-weight:700;">お問い合わせ</a> または GitHub Issues よりぜひお知らせください。
            @else
                <strong>⚠️ Public Beta Notice ({{ $yapVer }}):</strong><br>
                YetAnotherPress is currently in Public Beta ahead of v1.0.0. Both the public site and the entire Admin Console support all 11 languages out of the box, along with auto-translation on publish, built-in multilingual analytics, 6-layer chat &amp; reader file submission scanner, and Admin IP Allowlist &amp; Decoy Trap Auto-WAF. Feedback and bug reports are warmly welcomed via our <a href="{{ $langPrefix }}/contact" style="text-decoration:underline;font-weight:700;">Contact page</a> or GitHub Issues!
            @endif
        </div>
    @endif

    @if($downloads->isEmpty())
        <div class="prose-card">
            <p style="color:var(--t-muted);">{{ ($currentLang ?? 'ja') === 'ja' ? '現在公開中の配布ファイルはありません。' : 'No published downloads available.' }}</p>
        </div>
    @else
        <div style="display:grid;gap:18px;">
            @foreach($downloads as $dl)
                @php
                    $dlTs = (string) time();
                    $dlSessionId = session()->getId();
                    $dlSig = hash_hmac('sha256', "dl:{$dl->slug}:{$dlTs}:{$dlSessionId}", (string) config('app.key'));
                @endphp
                <article class="card" id="dl-{{ $dl->slug }}">
                    <div class="card-body">
                        <div class="card-meta">
                            <span class="badge-pin">{{ $du['cats'][$dl->category] ?? $dl->category }}</span>
                            <span class="badge-cat">{{ preg_match("/^[0-9]/", (string)$dl->version) ? "v" . $dl->version : $dl->version }}</span>
                            <span>{{ $dl->formattedSize() }}</span>
                            <span>{{ $du['dl_count'] }} {{ number_format($dl->download_count) }}</span>
                            <span>{{ $du['updated'] }} {{ $dl->updated_at->format('Y-m-d') }}</span>
                        </div>
                        <h2 class="card-title" style="margin-bottom:8px;">{{ $dl->title }}</h2>
                        @if($dl->description)
                            <p style="color:var(--t-muted);font-size:0.92rem;margin-bottom:14px;white-space:pre-wrap;">{{ $dl->description }}</p>
                        @endif
                        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;padding-top:12px;border-top:1px solid var(--t-border);">
                            <div style="font-family:ui-monospace,monospace;font-size:0.74rem;color:var(--t-muted);word-break:break-all;">
                                <strong>File:</strong> {{ $dl->original_name }}<br>
                                <strong>SHA-256:</strong> {{ $dl->sha256 }}
                            </div>
                            <form action="{{ route('blog.downloads.file', $dl->slug) }}" method="post" style="margin:0;">
                                @csrf
                                <input type="hidden" name="lang" value="{{ $currentLang ?? 'ja' }}">
                                <input type="hidden" name="_dl_ts" value="{{ $dlTs }}">
                                <input type="hidden" name="_dl_sig" value="{{ $dlSig }}">
                                <button type="submit" class="btn-cta" style="white-space:nowrap;cursor:pointer;border:none;">
                                    {{ $du['dl_btn'] }} ({{ $dl->formattedSize() }})
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
