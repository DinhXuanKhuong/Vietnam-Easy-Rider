@extends('site.layout')

@php
    use App\Enums\PageKey;
    use App\Services\PublicArticles;
    use App\Services\PublicLessons;
    use App\Services\PublicPages;
    use App\Services\PublicRentals;
    use App\Services\PublicTours;

    $locale = $language->value;
    $hero = $siteSettings['hero'] ?? [];
    $cta = $siteSettings['cta'] ?? [];
    $eyebrow = ($hero['eyebrow_'.$locale] ?? null) ?: __('site.home.eyebrow');
    $headline = ($hero['headline_'.$locale] ?? null) ?: ($homePage?->title ?: __('site.home.headline'));
    $subheadline = ($hero['subheadline_'.$locale] ?? null) ?: ($homePage?->summary ?: __('site.home.subheadline'));
    $primaryCta = ($cta['primary_label_'.$locale] ?? null) ?: __('site.home.primary_cta');
    $secondaryCta = ($cta['secondary_label_'.$locale] ?? null) ?: __('site.home.secondary_cta');
    $bookingNote = $cta['booking_note_'.$locale] ?? null;

    $heroImageAlt = ($heroMedia ?? null)?->altText($language) ?: $headline;
@endphp

@section('content')
    <section class="hero-band">
        <div class="wrap hero-live">
            <div class="hero-live-copy">
                <p class="eyebrow">{{ $eyebrow }}</p>
                <h1>{{ $headline }}</h1>
                <p class="hero-subheadline">{{ $subheadline }}</p>
                @if ($bookingNote)
                    <p class="hero-note">{{ $bookingNote }}</p>
                @endif
                <div class="hero-actions">
                    <a class="button" href="{{ PublicTours::indexUrl($language) }}">{{ $primaryCta }}</a>
                    <a class="button button-outline-light" href="{{ PublicPages::pageUrl($language, PageKey::Contact) }}">{{ $secondaryCta }}</a>
                </div>
            </div>
            <figure class="hero-media">
                @if (($heroMedia ?? null) && $heroMedia->variants !== [])
                    @include('site.tour-image', [
                        'image' => $heroMedia,
                        'preview' => false,
                        'eager' => true,
                        'publicRoute' => 'media.site.show',
                        'sizes' => '(max-width: 57rem) 100vw, 48vw',
                    ])
                @else
                    <picture>
                        <img src="/site-preview/media/vintage-easy-rider-hero.webp" alt="{{ $heroImageAlt }}" width="604" height="403" loading="eager" fetchpriority="high" decoding="async">
                    </picture>
                @endif
                <figcaption class="vintage-caption">
                    <span>{{ $locale === 'en' ? 'Original Vietnam Easy Rider · Est. 2000 in Da Lat' : 'Vietnam Original Easy Rider · Từ Đà Lạt năm 2000' }}</span>
                    <span>{{ $locale === 'en' ? 'Buon Ma Thuot Branch' : 'Chi nhánh Buôn Ma Thuột' }}</span>
                </figcaption>
            </figure>
        </div>
    </section>

    <section class="search-strip" aria-label="{{ __('site.search.title') }}">
        <div class="wrap">
            <form class="search-bar search-bar-card" method="get" action="{{ PublicPages::searchUrl($language) }}">
                <label>
                    <span>{{ __('site.search.label') }}</span>
                    <input type="search" name="q" maxlength="100" placeholder="{{ __('site.search.placeholder') }}">
                </label>
                <button class="button" type="submit">{{ __('site.search.submit') }}</button>
            </form>
        </div>
    </section>

    @if ($featuredTours->isNotEmpty())
        <section class="wrap section">
            <header class="section-heading">
                <h2>{{ __('site.home.tours_heading') }}</h2>
                <a class="text-link" href="{{ PublicTours::indexUrl($language) }}">{{ __('site.home.tours_all') }}</a>
            </header>
            <div class="cards">
                @foreach ($featuredTours as $item)
                    @include('site.tour-card', ['item' => $item, 'headingTag' => 'h3'])
                @endforeach
            </div>
        </section>
    @endif

    @if ($featuredRentals->isNotEmpty())
        <section class="wrap section section-compact-top">
            <header class="section-heading">
                <h2>{{ __('site.home.rentals_heading') }}</h2>
                <a class="text-link" href="{{ PublicRentals::indexUrl($language) }}">{{ __('site.home.rentals_all') }}</a>
            </header>
            <div class="cards">
                @foreach ($featuredRentals as $item)
                    @include('site.rental-card', ['item' => $item, 'headingTag' => 'h3'])
                @endforeach
            </div>
        </section>
    @endif

    @if ($lessonService && $lessonTranslation)
        @php
            $lessonPrice = app(\App\Support\PriceFormatter::class)->formatLesson($lessonService, $language, $lessonTranslation->price_unit_label);
        @endphp
        <section class="wrap section section-compact-top">
            <div class="lesson-banner">
                <div>
                    <p class="meta">{{ __('site.home.lessons_heading') }}</p>
                    <h2>{{ $lessonTranslation->title }}</h2>
                    @if ($lessonPrice !== null)
                        <p class="catalog-facts"><strong class="tabular price-accent">{{ $lessonPrice }}</strong></p>
                    @endif
                </div>
                <a class="button" href="{{ PublicLessons::url($language) }}">{{ __('site.home.lessons_cta') }}</a>
            </div>
        </section>
    @endif

    @if ($homePage && filled($homePage->body))
        <section class="wrap section section-compact-top">
            <div class="story-card prose-content">
                {!! $homePage->body !!}
            </div>
        </section>
    @endif

    @if ($featuredArticles->isNotEmpty())
        <section class="wrap section section-compact-top">
            <header class="section-heading">
                <h2>{{ __('site.home.articles_heading') }}</h2>
                <a class="text-link" href="{{ PublicArticles::indexUrl($language) }}">{{ __('site.home.articles_all') }}</a>
            </header>
            <div class="cards">
                @foreach ($featuredArticles as $item)
                    @include('site.article-card', ['item' => $item, 'headingTag' => 'h3'])
                @endforeach
            </div>
        </section>
    @endif

    @if ($featuredReviews->isNotEmpty())
        <section class="wrap section section-compact-top">
            <header class="section-heading">
                <h2>{{ __('site.home.reviews_heading') }}</h2>
                <a class="text-link" href="{{ PublicPages::reviewsUrl($language) }}">{{ __('site.home.reviews_all') }}</a>
            </header>
            <div class="cards">
                @foreach ($featuredReviews as $item)
                    <article class="card review-card">
                        <div class="card-body">
                            <p class="meta">
                                {{ $item->review->display_name }}
                                @if ($item->review->rating)
                                    · {{ __('site.reviews.rating', ['rating' => $item->review->rating]) }}
                                @endif
                            </p>
                            <blockquote>“{{ $item->quote }}”</blockquote>
                            @if ($item->review->source_label)
                                <p class="meta review-source">{{ $item->review->source_label }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($featuredFaqs->isNotEmpty())
        <section class="wrap section section-compact-top">
            <header class="section-heading">
                <h2>{{ __('site.home.faq_heading') }}</h2>
                <a class="text-link" href="{{ PublicPages::faqUrl($language) }}">{{ __('site.home.faq_all') }}</a>
            </header>
            <div class="faq-list">
                @foreach ($featuredFaqs as $item)
                    <details class="faq-item">
                        <summary>{{ $item->question }}</summary>
                        <p>{{ $item->answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif
@endsection
