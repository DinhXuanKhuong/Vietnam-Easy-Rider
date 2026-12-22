@php
    use App\Enums\Locale;
    use App\Enums\PageKey;
    use App\Services\PublicArticles;
    use App\Services\PublicLessons;
    use App\Services\PublicPages;
    use App\Services\PublicRentals;
    use App\Services\PublicTours;

    $locale = $language->value;
    $alternate = $language->alternate();
    $siteSettings = $siteSettings ?? app(\App\Services\SiteSettings::class)->all();
    $logoMedia = $logoMedia ?? app(\App\Services\PublicPages::class)->siteMedia($siteSettings['brand']['logo_media_id'] ?? null);
    $brandName = ($siteSettings['brand']['site_name'] ?? null) ?: 'Vietnam Easy Rider';
    $footer = $siteSettings['footer'] ?? [];
    $footerSummary = ($footer['about_'.$locale] ?? null) ?: __('site.footer.default_summary');
    $footerCopyright = ($footer['copyright_'.$locale] ?? null) ?: '© '.$brandName;

    $logoUrl = '/site-preview/media/vietnam-easy-rider-logo.png';
    $logoAlt = $brandName;
    $logoWidth = 211;
    $logoHeight = 87;
    if (($logoMedia ?? null) && $logoMedia->variants !== []) {
        $sizes = array_keys($logoMedia->variants);
        sort($sizes);
        $chosenSize = $sizes[0];
        $logoUrl = route('media.site.show', ['image' => $logoMedia->public_id, 'size' => $chosenSize], absolute: false);
        $logoAlt = $logoMedia->altText($language) ?: $brandName;
        $logoWidth = $logoMedia->variants[$chosenSize]['width'] ?? 211;
        $logoHeight = $logoMedia->variants[$chosenSize]['height'] ?? 87;
    }

    $navItems = [
        ['key' => 'about', 'href' => PublicPages::pageUrl($language, PageKey::About), 'label' => __('site.nav.about')],
        ['key' => 'tours', 'href' => PublicTours::indexUrl($language), 'label' => __('site.nav.tours')],
        ['key' => 'rentals', 'href' => PublicRentals::indexUrl($language), 'label' => __('site.nav.rentals')],
        ['key' => 'lessons', 'href' => PublicLessons::url($language), 'label' => __('site.nav.lessons')],
        ['key' => 'blog', 'href' => PublicArticles::indexUrl($language), 'label' => __('site.nav.blog')],
        ['key' => 'contact', 'href' => PublicPages::pageUrl($language, PageKey::Contact), 'label' => __('site.nav.contact')],
        ['key' => 'search', 'href' => PublicPages::searchUrl($language), 'label' => __('site.nav.search')],
    ];

    $channels = app(\App\Support\DirectContactLinks::class)->forContext($language);
    $address = $channels['address'];
    $directionsUrl = $channels['directions_url'];
    $phone = $channels['phone'];
    $telHref = $channels['tel_href'];
    $whatsappUrl = $channels['whatsapp_url'];
    $zaloUrl = $channels['zalo_url'];
    $instagramUrl = $channels['instagram_url'];
    $facebookUrl = $channels['facebook_url'];
    $email = $channels['email'];
    $mailtoHref = $channels['mailto_href'];
@endphp
<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('site.seo-head')
    @include('site.favicon')
    <link rel="stylesheet" href="/site-preview/style.css?v=20261222-170b">
    <script src="/site-preview/preview.js" defer></script>
    @stack('page-scripts')
</head>
<body>
<a class="skip" href="#content">{{ __('site.skip') }}</a>
<header class="masthead">
    <div class="wrap masthead-inner">
        <a class="wordmark" href="{{ PublicPages::homeUrl($language) }}">
            <img class="brand-logo" src="{{ $logoUrl }}" alt="{{ $logoAlt }}" width="{{ $logoWidth }}" height="{{ $logoHeight }}" loading="eager" decoding="async">
        </a>
        <nav class="desktop" aria-label="{{ __('site.menu') }}">
            @foreach ($navItems as $item)
                <a href="{{ $item['href'] }}" class="nav-{{ $item['key'] }}" @if (($currentSection ?? '') === $item['key']) aria-current="page" @endif>
                    @if ($item['key'] === 'search')
                        @include('site.search-icon')
                    @endif
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
        <div class="masthead-actions">
            <div class="language" aria-label="{{ __('site.language') }}">
                @if ($language === Locale::English)
                    <span class="lang-active" aria-current="true">EN</span>
                    <a data-language-switch href="{{ $alternateUrl }}" lang="vi" hreflang="vi" aria-label="VI — Tiếng Việt">VI</a>
                @else
                    <a data-language-switch href="{{ $alternateUrl }}" lang="en" hreflang="en" aria-label="EN — English">EN</a>
                    <span class="lang-active" aria-current="true">VI</span>
                @endif
            </div>
            <details class="mobile">
                <summary>
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
                    <span class="menu-label">{{ __('site.menu') }}</span>
                </summary>
                <nav aria-label="{{ __('site.menu') }}">
                    @foreach ($navItems as $item)
                        <a href="{{ $item['href'] }}" @if (($currentSection ?? '') === $item['key']) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @endforeach
                </nav>
            </details>
        </div>
    </div>
</header>
<main id="content" tabindex="-1">
    @yield('content')
</main>
@stack('floating-actions')
<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="footer-brand">
            <a class="wordmark" href="{{ PublicPages::homeUrl($language) }}">
                <img class="brand-logo" src="{{ $logoUrl }}" alt="{{ $logoAlt }}" width="{{ $logoWidth }}" height="{{ $logoHeight }}" loading="lazy" decoding="async">
            </a>
            <p class="footer-about">{{ $footerSummary }}</p>
            <p class="footer-origin">
                {{ $language === Locale::English ? 'Original Da Lat home:' : 'Trang gốc tại Đà Lạt:' }}
                <a href="https://vietnameasyrider.net/" rel="noopener noreferrer">vietnameasyrider.net</a>
            </p>
            @if ($address)
                <p class="footer-location">
                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    <a href="{{ $directionsUrl }}" rel="noopener noreferrer">{{ $address }}</a>
                </p>
            @endif
        </div>

        <nav class="footer-col" aria-label="{{ __('site.footer.explore') }}">
            <h2 class="footer-heading">{{ __('site.footer.explore') }}</h2>
            <ul class="footer-nav-list">
                <li><a href="{{ PublicPages::pageUrl($language, PageKey::About) }}">{{ __('site.nav.about') }}</a></li>
                <li><a href="{{ PublicTours::indexUrl($language) }}">{{ __('site.nav.tours') }}</a></li>
                <li><a href="{{ PublicRentals::indexUrl($language) }}">{{ __('site.nav.rentals') }}</a></li>
                <li><a href="{{ PublicLessons::url($language) }}">{{ __('site.nav.lessons') }}</a></li>
                <li><a href="{{ PublicArticles::indexUrl($language) }}">{{ __('site.nav.blog') }}</a></li>
            </ul>
        </nav>

        <nav class="footer-col" aria-label="{{ __('site.footer.faq') }}">
            <h2 class="footer-heading">{{ $language === Locale::English ? 'Information' : 'Thông tin' }}</h2>
            <ul class="footer-nav-list">
                <li><a href="{{ PublicPages::reviewsUrl($language) }}">{{ __('site.footer.reviews') }}</a></li>
                <li><a href="{{ PublicPages::faqUrl($language) }}">{{ __('site.footer.faq') }}</a></li>
                <li><a href="{{ PublicPages::pageUrl($language, PageKey::Terms) }}">{{ __('site.footer.terms') }}</a></li>
                <li><a href="{{ PublicPages::pageUrl($language, PageKey::Privacy) }}">{{ __('site.footer.privacy') }}</a></li>
                <li><a href="{{ PublicPages::searchUrl($language) }}">{{ __('site.footer.search') }}</a></li>
                <li><a href="/credits.html">{{ __('site.footer.credits') }}</a></li>
            </ul>
        </nav>

        <div class="footer-col footer-channels">
            <h2 class="footer-heading">{{ __('site.footer.contact_us') }}</h2>
            <ul class="contact-channels">
                <li>
                    <span class="channel-label">
                        <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        {{ __('site.contact.phone') }}
                    </span>
                    <a class="tabular" href="{{ $telHref }}">{{ $phone }}</a>
                </li>
                @if ($email && $mailtoHref)
                    <li>
                        <span class="channel-label">
                            <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                            {{ __('site.contact.email') }}
                        </span>
                        <a href="{{ $mailtoHref }}">{{ $email }}</a>
                    </li>
                @endif
                <li>
                    <span class="channel-label">
                        <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                        WhatsApp
                    </span>
                    <a class="tabular" href="{{ $whatsappUrl }}" rel="noopener noreferrer">{{ $phone }}</a>
                </li>
                <li>
                    <span class="channel-label">
                        <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                        Zalo
                    </span>
                    <a class="tabular" href="{{ $zaloUrl }}" rel="noopener noreferrer">{{ $phone }}</a>
                </li>
                <li>
                    <span class="channel-label">
                        <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
                        Instagram
                    </span>
                    <a href="{{ $instagramUrl }}" rel="noopener noreferrer">@vietnam_dalat_easyrider</a>
                </li>
                @if ($facebookUrl)
                    <li>
                        <span class="channel-label">Facebook</span>
                        <a href="{{ $facebookUrl }}" rel="noopener noreferrer">Facebook</a>
                    </li>
                @endif
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="wrap footer-bottom-inner">
            <p class="footer-copy">{{ $footerCopyright }}</p>
            <div class="footer-lang" aria-label="{{ __('site.language') }}">
                @if ($language === Locale::English)
                    <span aria-current="true">English</span>
                    <span class="sep" aria-hidden="true">/</span>
                    <a href="{{ $alternateUrl }}" lang="vi" hreflang="vi">Tiếng Việt</a>
                @else
                    <a href="{{ $alternateUrl }}" lang="en" hreflang="en">English</a>
                    <span class="sep" aria-hidden="true">/</span>
                    <span aria-current="true">Tiếng Việt</span>
                @endif
            </div>
        </div>
    </div>
</footer>
</body>
</html>
