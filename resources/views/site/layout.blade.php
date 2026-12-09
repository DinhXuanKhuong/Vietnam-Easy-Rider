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
    $brandName = ($siteSettings['brand']['site_name'] ?? null) ?: 'Vietnam Easy Rider';
    $contact = $siteSettings['contact'] ?? [];
    $footer = $siteSettings['footer'] ?? [];
    $footerSummary = ($footer['about_'.$locale] ?? null) ?: __('site.footer.default_summary');
    $footerCopyright = $footer['copyright_'.$locale] ?? null;

    $logoUrl = '/site-preview/media/vietnam-easy-rider-logo.png';
    $logoAlt = $brandName;
    if (($logoMedia ?? null) && $logoMedia->variants !== []) {
        $sizes = array_keys($logoMedia->variants);
        sort($sizes);
        $logoUrl = route('media.site.show', ['image' => $logoMedia->public_id, 'size' => $sizes[0]], absolute: false);
        $logoAlt = $logoMedia->altText($language) ?: $brandName;
    }

    $navItems = [
        ['key' => 'tours', 'href' => PublicTours::indexUrl($language), 'label' => __('site.nav.tours')],
        ['key' => 'rentals', 'href' => PublicRentals::indexUrl($language), 'label' => __('site.nav.rentals')],
        ['key' => 'lessons', 'href' => PublicLessons::url($language), 'label' => __('site.nav.lessons')],
        ['key' => 'blog', 'href' => PublicArticles::indexUrl($language), 'label' => __('site.nav.blog')],
        ['key' => 'about', 'href' => PublicPages::pageUrl($language, PageKey::About), 'label' => __('site.nav.about')],
        ['key' => 'contact', 'href' => PublicPages::pageUrl($language, PageKey::Contact), 'label' => __('site.nav.contact')],
        ['key' => 'search', 'href' => PublicPages::searchUrl($language), 'label' => __('site.nav.search')],
    ];

    $phone = ($contact['phone'] ?? null) ?: '+84 772 219 890';
    $telHref = 'tel:'.preg_replace('/[^+0-9]/', '', $phone);
    $whatsappUrl = ($contact['whatsapp_url'] ?? null) ?: 'https://wa.me/84772219890';
    $zaloUrl = ($contact['zalo_url'] ?? null) ?: 'https://zalo.me/84772219890';
    $instagramUrl = ($contact['instagram_url'] ?? null) ?: 'https://www.instagram.com/vietnam_dalat_easyrider/';
    $facebookUrl = $contact['facebook_url'] ?? null;
    $email = $contact['email'] ?? null;
@endphp
<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="{{ $pageDescription }}">
    <title>{{ $pageTitle }} | {{ $brandName }}</title>
    <link rel="alternate" hreflang="{{ $alternate->value }}" href="{{ $alternateHreflangUrl ?? $alternateUrl }}">
    <link rel="stylesheet" href="/site-preview/style.css">
    <script src="/site-preview/preview.js" defer></script>
</head>
<body>
<a class="skip" href="#content">{{ __('site.skip') }}</a>
<header class="masthead">
    <div class="wrap masthead-inner">
        <a class="wordmark" href="{{ PublicPages::homeUrl($language) }}">
            <img class="brand-logo" src="{{ $logoUrl }}" alt="{{ $logoAlt }}" width="211" height="87">
        </a>
        <nav class="desktop" aria-label="{{ __('site.menu') }}">
            @foreach ($navItems as $item)
                <a href="{{ $item['href'] }}" @if (($currentSection ?? '') === $item['key']) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <div class="language" aria-label="{{ __('site.language') }}">
            @if ($language === Locale::English)
                <span>EN</span>
                <a data-language-switch href="{{ $alternateUrl }}" lang="vi" hreflang="vi" aria-label="Tiếng Việt">VI</a>
            @else
                <a data-language-switch href="{{ $alternateUrl }}" lang="en" hreflang="en" aria-label="English">EN</a>
                <span>VI</span>
            @endif
        </div>
        <details class="mobile">
            <summary>{{ __('site.menu') }}</summary>
            <nav aria-label="{{ __('site.menu') }}">
                @foreach ($navItems as $item)
                    <a href="{{ $item['href'] }}" @if (($currentSection ?? '') === $item['key']) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>
        </details>
    </div>
</header>
<main id="content" tabindex="-1">
    @yield('content')
</main>
<footer>
    <div class="wrap footer">
        <a class="wordmark" href="{{ PublicPages::homeUrl($language) }}">
            <img class="brand-logo" src="{{ $logoUrl }}" alt="{{ $logoAlt }}" width="211" height="87">
        </a>
        <div class="footer-summary">
            <p>{{ $footerSummary }}</p>
            <nav class="footer-links" aria-label="{{ __('site.footer.explore') }}">
                <a href="{{ PublicPages::reviewsUrl($language) }}">{{ __('site.footer.reviews') }}</a>
                <a href="{{ PublicPages::faqUrl($language) }}">{{ __('site.footer.faq') }}</a>
                <a href="{{ PublicPages::pageUrl($language, PageKey::Terms) }}">{{ __('site.footer.terms') }}</a>
                <a href="{{ PublicPages::pageUrl($language, PageKey::Privacy) }}">{{ __('site.footer.privacy') }}</a>
                <a href="{{ PublicPages::searchUrl($language) }}">{{ __('site.footer.search') }}</a>
                <a href="/credits.html">{{ __('site.footer.credits') }}</a>
            </nav>
            @if ($footerCopyright)
                <p class="meta">{{ $footerCopyright }}</p>
            @endif
        </div>
        <div class="footer-channels">
            <h2>{{ __('site.footer.contact_us') }}</h2>
            <ul class="contact-channels">
                <li><span>{{ __('site.contact.phone') }}</span> <a href="{{ $telHref }}">{{ $phone }}</a></li>
                @if ($email)
                    <li><span>{{ __('site.contact.email') }}</span> <a href="mailto:{{ $email }}">{{ $email }}</a></li>
                @endif
                <li><span>WhatsApp</span> <a href="{{ $whatsappUrl }}" rel="noopener noreferrer">{{ $phone }}</a></li>
                <li><span>Zalo</span> <a href="{{ $zaloUrl }}" rel="noopener noreferrer">{{ $phone }}</a></li>
                <li><span>Instagram</span> <a href="{{ $instagramUrl }}" rel="noopener noreferrer">Instagram</a></li>
                @if ($facebookUrl)
                    <li><span>Facebook</span> <a href="{{ $facebookUrl }}" rel="noopener noreferrer">Facebook</a></li>
                @endif
            </ul>
        </div>
    </div>
</footer>
</body>
</html>
