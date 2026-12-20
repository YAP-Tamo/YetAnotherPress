@extends('layouts.blog')

@section('title', $siteTitle . ($siteTagline ? ' — ' . $siteTagline : ''))

@php
$extra = is_array($corp['extra'] ?? null) ? $corp['extra'] : [];
$heroImg = $extra['hero_image'] ?? '';
$heroOverlay = $extra['hero_overlay'] ?? 'linear-gradient(120deg, rgba(15,23,42,0.72) 0%, rgba(15,23,42,0.48) 100%)';
$heroTextColor = $extra['hero_text_color'] ?? '#ffffff';
$heroSubColor = $extra['hero_sub_color'] ?? 'rgba(255,255,255,0.92)';
$servicesTitle = $extra['services_title'] ?? '主な特徴・ご案内';
$newsTitle = $extra['news_title'] ?? 'お知らせ・最新情報';
$ctaSecondaryLabel = $extra['cta_secondary_label'] ?? 'アクセス・営業時間';
$ctaSecondaryUrl = $extra['cta_secondary_url'] ?? '#access';
$concept = is_array($extra['concept'] ?? null) ? $extra['concept'] : null;
$menuSections = is_array($extra['menu_sections'] ?? null) ? $extra['menu_sections'] : [];
$menuTitle = $extra['menu_title'] ?? 'メニュー・料金のご案内';
$testimonials = is_array($extra['testimonials'] ?? null) ? $extra['testimonials'] : [];
$testimonialsTitle = $extra['testimonials_title'] ?? 'お客様の声';
$hours = is_array($extra['hours'] ?? null) ? $extra['hours'] : null;
$access = is_array($extra['access'] ?? null) ? $extra['access'] : null;
$bottomCta = is_array($extra['bottom_cta'] ?? null) ? $extra['bottom_cta'] : null;
@endphp

@section('hero')
    @if($heroImg)
        <section class="hero" style="position:relative;overflow:hidden;padding:86px 0 78px;background-image:{{ $heroOverlay }}, url('{{ $heroImg }}');background-size:cover;background-position:center;border-bottom:1px solid var(--t-border);">
            <div class="wrap" style="text-align:center;position:relative;z-index:2;">
                <div class="hero-badge" style="background:rgba(255,255,255,0.16);color:{{ $heroTextColor }};border:1px solid rgba(255,255,255,0.35);backdrop-filter:blur(6px);">{{ $corp['company_name'] ?? $siteTitle }}</div>
                <h1 style="max-width:980px;margin:0 auto 16px;color:{{ $heroTextColor }};text-shadow:0 2px 14px rgba(0,0,0,0.28);text-wrap:balance;word-break:auto-phrase;">{!! nl2br(e($corp['hero_title'] ?? $siteTitle)) !!}</h1>
                @if(!empty($corp['hero_subtitle']))
                    <p style="margin:0 auto 28px;max-width:780px;color:{{ $heroSubColor }};text-shadow:0 1px 8px rgba(0,0,0,0.25);line-height:1.85;font-size:1.02rem;">{!! nl2br(e($corp['hero_subtitle'])) !!}</p>
                @endif
                <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                    <a href="{{ ($langPrefix ?? '') . ($corp['hero_cta_url'] ?? '/reserve') }}" class="btn-cta" style="padding:13px 28px;font-size:0.98rem;">{{ $corp['hero_cta_label'] ?? 'Web予約はこちら' }}</a>
                    <a href="{{ str_starts_with($ctaSecondaryUrl, '#') ? $ctaSecondaryUrl : (($langPrefix ?? '') . $ctaSecondaryUrl) }}" style="display:inline-flex;align-items:center;padding:12px 24px;border-radius:999px;background:rgba(255,255,255,0.92);color:#0f172a;font-weight:700;font-size:0.94rem;text-decoration:none;border:1px solid rgba(255,255,255,0.6);">{{ $ctaSecondaryLabel }}</a>
                </div>
            </div>
        </section>
    @else
        <section class="hero" style="background:linear-gradient(135deg, var(--t-surface) 0%, var(--t-surface-alt) 100%);padding:48px 0;">
            <div class="wrap" style="text-align:center;">
                <div class="hero-badge">{{ $corp['company_name'] ?? $siteTitle }}</div>
                <h1 style="max-width:1040px;margin:0 auto 14px;text-wrap:balance;word-break:auto-phrase;">{!! nl2br(e($corp['hero_title'] ?? $siteTitle)) !!}</h1>
                @if(!empty($corp['hero_subtitle']))
                    <p style="margin:0 auto 24px;max-width:860px;line-height:1.8;">{!! nl2br(e($corp['hero_subtitle'])) !!}</p>
                @endif
                <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
                    <a href="{{ ($langPrefix ?? '') . ($corp['hero_cta_url'] ?? '/contact') }}" class="btn-cta">{{ $corp['hero_cta_label'] ?? 'お問い合わせ' }}</a>
                    <a href="{{ ($langPrefix ?? '') . '/news' }}" class="cat-pill" style="padding:10px 20px;font-size:0.92rem;">お知らせ一覧 →</a>
                </div>
            </div>
        </section>
    @endif
@endsection

@section('content')
<style>
  .ind-section { margin-bottom: 44px; }
  .ind-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
  .ind-table th, .ind-table td { border: 1px solid var(--t-border); padding: 10px 8px; text-align: center; }
  .ind-table th { background: var(--t-surface-alt); font-weight: 700; color: var(--t-text); }
  .ind-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; align-items: start; }
  .ind-menu-row { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 10px 0; border-bottom: 1px dashed var(--t-border); }
  .ind-menu-row:last-child { border-bottom: none; }
  .ind-quote { background: var(--t-surface); border: 1px solid var(--t-border); border-radius: var(--t-radius, 14px); padding: 20px; position: relative; }
  @media (max-width: 780px) { .ind-grid-2 { grid-template-columns: 1fr; } }
</style>

    {{-- 1. お知らせ・告知 --}}
    <section class="ind-section" id="news">
        <div class="section-heading">
            <h2>{{ $newsTitle }}</h2>
            <a href="{{ ($langPrefix ?? '') . '/news' }}" style="font-size:0.86rem;font-weight:700;">一覧を見る →</a>
        </div>
        <div class="prose-card" style="padding:10px 22px;">
            @forelse($posts->take(5) as $p)
                <div style="display:flex;align-items:center;gap:12px;padding:13px 0;border-bottom:1px solid var(--t-border);flex-wrap:wrap;">
                    <span style="font-family:monospace;font-size:0.84rem;color:var(--t-muted);">{{ ($p->published_at ?? $p->created_at)->copy()->timezone($displayTz ?? \App\Services\TranslationService::timezoneFor($currentLang ?? 'ja'))->format('Y.m.d') }}</span>
                    @if($p->category)
                        <span class="badge-cat">{{ $p->category->name }}</span>
                    @endif
                    <a href="{{ ($langPrefix ?? '') . '/post/' . $p->slug }}" style="font-weight:700;color:var(--t-text);flex:1;min-width:220px;">{{ $p->title }}</a>
                </div>
            @empty
                <p style="color:var(--t-muted);padding:10px 0;">現在公開中のお知らせはありません。</p>
            @endforelse
        </div>
    </section>

    {{-- 2. コンセプト・ご挨拶 --}}
    @if($concept)
        <section class="ind-section" id="about">
            <div class="section-heading">
                <h2>{{ $concept['heading'] ?? 'ご案内・コンセプト' }}</h2>
            </div>
            <div class="prose-card" style="padding:26px 28px;">
                @if(!empty($concept['lead']))
                    <p style="font-size:1.12rem;font-weight:700;color:var(--t-primary);margin-top:0;margin-bottom:14px;">{{ $concept['lead'] }}</p>
                @endif
                @foreach((array)($concept['paragraphs'] ?? []) as $para)
                    <p style="color:var(--t-text);line-height:1.9;margin:0 0 12px;">{{ $para }}</p>
                @endforeach
                @if(!empty($concept['signature']))
                    <p style="text-align:right;font-weight:700;color:var(--t-muted);margin:16px 0 0;font-size:0.9rem;">{{ $concept['signature'] }}</p>
                @endif
            </div>
        </section>
    @endif

    {{-- 3. サービス・診療科目・特徴カード --}}
    @if(!empty($corp['services']))
        <section class="ind-section" id="services">
            <div class="section-heading">
                <h2>{{ $servicesTitle }}</h2>
            </div>
            <div class="posts-grid-3">
                @foreach($corp['services'] as $sv)
                    <div class="card" style="padding:24px;text-align:center;">
                        <div style="font-size:2.1rem;margin-bottom:10px;">{{ $sv['icon'] ?? '✨' }}</div>
                        <h3 style="font-size:1.06rem;margin-bottom:8px;color:var(--t-text);">{{ $sv['title'] ?? '' }}</h3>
                        <p style="font-size:0.88rem;color:var(--t-muted);line-height:1.7;margin:0;">{{ $sv['desc'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4. メニュー・料金表 --}}
    @if(!empty($menuSections))
        <section class="ind-section" id="menu">
            <div class="section-heading">
                <h2>{{ $menuTitle }}</h2>
            </div>
            <div class="ind-grid-2">
                @foreach($menuSections as $sec)
                    <div class="prose-card" style="padding:22px 24px;">
                        <h3 style="margin:0 0 12px;font-size:1.06rem;color:var(--t-primary);border-bottom:2px solid var(--t-primary);padding-bottom:6px;">{{ $sec['title'] ?? '' }}</h3>
                        @foreach((array)($sec['items'] ?? []) as $item)
                            <div class="ind-menu-row">
                                <div>
                                    <div style="font-weight:700;color:var(--t-text);">{{ $item['name'] ?? '' }}</div>
                                    @if(!empty($item['note']))
                                        <div style="font-size:0.8rem;color:var(--t-muted);">{{ $item['note'] }}</div>
                                    @endif
                                </div>
                                <div style="font-weight:800;color:var(--t-primary);white-space:nowrap;">{{ $item['price'] ?? '' }}</div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 5. 常連客のコメント・お客様の声 --}}
    @if(!empty($testimonials))
        <section class="ind-section" id="voices">
            <div class="section-heading">
                <h2>{{ $testimonialsTitle }}</h2>
            </div>
            <div class="posts-grid-3">
                @foreach($testimonials as $vo)
                    <div class="ind-quote">
                        <div style="font-size:0.82rem;color:var(--t-secondary);margin-bottom:8px;">★★★★★</div>
                        <p style="font-size:0.88rem;line-height:1.8;color:var(--t-text);margin:0 0 14px;">「{{ $vo['comment'] ?? '' }}」</p>
                        <div style="font-size:0.8rem;font-weight:700;color:var(--t-muted);text-align:right;">— {{ $vo['author'] ?? '' }}</div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 6. 営業時間・診療時間 ＆ アクセス地図 --}}
    @if($hours || $access)
        <section class="ind-section" id="access">
            <div class="section-heading">
                <h2>{{ $hours['section_title'] ?? '営業時間・アクセス' }}</h2>
            </div>
            <div class="ind-grid-2">
                <div class="prose-card" style="padding:22px 24px;">
                    @if($hours)
                        <h3 style="margin:0 0 12px;font-size:1.02rem;color:var(--t-primary);">{{ $hours['table_title'] ?? '営業時間' }}</h3>
                        <div style="overflow-x:auto;">
                            <table class="ind-table">
                                <thead>
                                    <tr>
                                        @foreach((array)($hours['headers'] ?? []) as $h)
                                            <th>{{ $h }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach((array)($hours['rows'] ?? []) as $row)
                                        <tr>
                                            @foreach($row as $cell)
                                                <td>{{ $cell }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if(!empty($hours['note']))
                            <p style="font-size:0.82rem;color:var(--t-muted);margin:10px 0 18px;line-height:1.6;">{!! nl2br(e($hours['note'])) !!}</p>
                        @endif
                    @endif

                    @if($access)
                        <h3 style="margin:0 0 10px;font-size:1.02rem;color:var(--t-primary);">施設情報・お問い合わせ先（架空）</h3>
                        <dl style="margin:0;font-size:0.88rem;line-height:1.8;">
                            @foreach((array)($access['details'] ?? []) as $k => $v)
                                <div style="display:flex;gap:12px;padding:6px 0;border-bottom:1px solid var(--t-border);">
                                    <dt style="min-width:86px;font-weight:700;color:var(--t-muted);">{{ $k }}</dt>
                                    <dd style="margin:0;color:var(--t-text);">{{ $v }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </div>

                @if(!empty($access['map_embed_url']))
                    <div class="prose-card" style="padding:14px;">
                        <iframe
                            src="{{ $access['map_embed_url'] }}"
                            title="アクセスマップ（サンプル位置）"
                            style="width:100%;height:340px;border:0;border-radius:10px;display:block;"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"></iframe>
                        <p style="font-size:0.78rem;color:var(--t-muted);margin:10px 4px 2px;">{{ $access['map_caption'] ?? '※ 上記の地図はサンプル表示用の架空エリアです。実在の施設とは関係ありません。' }}</p>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- 7. Web予約・お問い合わせ CTA --}}
    <section class="prose-card" style="text-align:center;background:var(--t-surface-alt);padding:32px 24px;">
        <h2 style="margin-bottom:8px;font-size:1.28rem;">{{ $bottomCta['title'] ?? 'ご予約・お問い合わせ' }}</h2>
        <p style="color:var(--t-muted);font-size:0.92rem;margin-bottom:18px;max-width:640px;margin-left:auto;margin-right:auto;">{{ $bottomCta['desc'] ?? '24時間いつでもWebからご予約いただけます。ご不明点はお問い合わせフォームよりお気軽にご連絡ください。' }}</p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <a href="{{ ($langPrefix ?? '') . ($bottomCta['primary_url'] ?? '/reserve') }}" class="btn-cta">{{ $bottomCta['primary_label'] ?? '📅 Web予約ページへ進む' }}</a>
            <a href="{{ ($langPrefix ?? '') . '/contact' }}" class="cat-pill" style="padding:11px 22px;font-size:0.92rem;">📩 お問い合わせフォーム</a>
        </div>
    </section>
@endsection
