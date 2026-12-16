<aside class="sidebar">
    @foreach($theme['sidebar_widgets'] ?? [] as $w)
        @if(!empty($w['enabled']))
            @if($w['id'] === 'about')
                @php
                    $profile = $theme['profile'] ?? [];
                    $profileAvatar = !empty($profile['avatar_url']) ? $profile['avatar_url'] : (!empty($theme['logo_url']) ? $theme['logo_url'] : null);
                    $profileName = isset($profile['name']) && trim((string) $profile['name']) !== '' ? $profile['name'] : $siteTitle;
                    $profileRole = $profile['role'] ?? '';
                    $profileBio = isset($profile['bio']) && trim((string) $profile['bio']) !== '' ? $profile['bio'] : ($siteTagline ?: '');
                    $profileTags = is_array($profile['tags'] ?? null) ? $profile['tags'] : [];
                    $profileLink = array_key_exists('link_url', $profile) ? (string) $profile['link_url'] : '/page/about';
                    $profileLinkLabel = !empty($profile['link_label']) ? $profile['link_label'] : ($ui['about_lab'] ?? '詳しく見る →');
                    $showMessageBtn = array_key_exists('show_message_btn', $profile) ? (bool) $profile['show_message_btn'] : true;
                @endphp
                <div class="widget widget-profile">
                    <div class="profile-cover"></div>
                    <div class="profile-body">
                        @if($profileAvatar)
                            <img src="{{ $profileAvatar }}" alt="{{ $profileName }}" class="profile-avatar">
                        @endif
                        <div class="profile-name">{{ $profileName }}</div>
                        @if($profileRole)
                            <div class="profile-role">{{ $profileRole }}</div>
                        @endif
                        @if($profileBio)
                            <p class="profile-bio">{{ $profileBio }}</p>
                        @endif
                        @if(!empty($profileTags))
                            <div class="profile-tags">
                                @foreach($profileTags as $ptag)
                                    <span class="profile-tag">{{ $ptag }}</span>
                                @endforeach
                            </div>
                        @endif
                        @if($profileLink || $showMessageBtn)
                            @php $locProfileLink = $profileLink && str_starts_with($profileLink, '/') ? (($langPrefix ?? '') . $profileLink) : $profileLink; @endphp
                            <div style="display:grid;gap:8px;">
                                @if($profileLink)
                                    <a href="{{ $locProfileLink }}" class="profile-btn">{{ ($currentLang ?? 'ja') === 'ja' ? $profileLinkLabel : ($ui['about_lab'] ?? $profileLinkLabel) }}</a>
                                @endif
                                @if($showMessageBtn)
                                    <a href="{{ ($locProfileLink ?: (($langPrefix ?? '') . '/contact')) }}{{ $locProfileLink ? '#comments' : '' }}" class="profile-btn" style="background:var(--t-primary);border-color:var(--t-primary);color:#ffffff;">{{ $ui['send_message'] ?? '💬 メッセージを送る' }}</a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
                {!! \App\Services\AdManager::renderSlot('sidebar_top', $currentLang ?? 'ja') !!}
            @elseif($w['id'] === 'search')
                <div class="widget">
                    <h3>{{ ($currentLang ?? 'ja') === 'ja' ? ($w['label'] ?? '記事検索') : ($ui['search'] ?? 'Search') }}</h3>
                    <form action="{{ ($langPrefix ?? '') . '/search' }}" method="get">
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $ui['search_placeholder'] ?? 'キーワードで検索...' }}">
                    </form>
                </div>
            @elseif($w['id'] === 'categories')
                <div class="widget">
                    <h3>{{ ($currentLang ?? 'ja') === 'ja' ? ($w['label'] ?? 'カテゴリー') : ($ui['categories'] ?? 'Categories') }}</h3>
                    <ul>
                        @foreach($allCategories as $cat)
                            <li>
                                <a href="{{ ($langPrefix ?? '') . '/category/' . $cat->slug }}">
                                    <span>{{ $cat->name }}</span>
                                    <span class="widget-count">{{ $cat->posts_count }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @elseif($w['id'] === 'recent')
                <div class="widget">
                    <h3>{{ ($currentLang ?? 'ja') === 'ja' ? ($w['label'] ?? '最新記事') : ($ui['recent_posts'] ?? 'Recent Posts') }}</h3>
                    <ul>
                        @foreach($recentPosts as $rp)
                            <li>
                                <a href="{{ ($langPrefix ?? '') . '/post/' . $rp->slug }}">{{ $rp->title }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @elseif($w['id'] === 'tags' && $allTags->isNotEmpty())
                <div class="widget">
                    <h3>{{ ($currentLang ?? 'ja') === 'ja' ? ($w['label'] ?? 'タグクラウド') : ($ui['tags'] ?? 'Tags') }}</h3>
                    <div class="tag-row">
                        @foreach($allTags as $tg)
                            <a href="{{ ($langPrefix ?? '') . '/tag/' . $tg->slug }}" class="tag-chip">#{{ $tg->name }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    @endforeach
    {!! \App\Services\AdManager::renderSlot('sidebar_bottom', $currentLang ?? 'ja') !!}
</aside>
