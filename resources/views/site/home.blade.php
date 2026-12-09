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
    <section class="wrap section hero-live">
        <div class="section-intro">
            <p class="eyebrow">{{ $eyebrow }}</p>
            <h1>{{ $headline }}</h1>
            <p>{{ $subheadline }}</p>
            @if ($bookingNote)
                <p class="meta">{{ $bookingNote }}</p>
            @endif
            <div class="catalog-actions">
                <a class="button" href="{{ PublicTours::indexUrl($language) }}">{{ $primaryCta }}</a>
                <a class="text-link" href="{{ PublicPages::pageUrl($language, PageKey::Contact) }}">{{ $secondaryCta }}</a>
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
                    <source media="(max-width: 38rem)" srcset="/site-preview/media/ride-overlook-mobile.webp">
                    <img src="/site-preview/media/ride-overlook.webp" alt="{{ $heroImageAlt }}" width="900" height="600" loading="eager" fetchpriority="high" decoding="async">
                </picture>
            @endif
        </figure>
    </section>

    <section class="wrap section" aria-label="{{ __('site.search.title') }}">
        <form class="search-bar" method="get" action="{{ PublicPages::searchUrl($language) }}">
            <label>
                <span>{{ __('site.search.label') }}</span>
                <input type="search" name="q" maxlength="100" placeholder="{{ __('site.search.placeholder') }}">
            </label>
            <button class="button" type="submit">{{ __('site.search.submit') }}</button>
        </form>
    </section>

    @if ($homePage && filled($homePage->body))
        <section class="wrap section">
            <div class="prose-content">
                {!! $homePage->body !!}
            </div>
        </section>
    @endif

    @if ($featuredTours->isNotEmpty())
        <section class="wrap section">
            <header class="section-intro">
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
        <section class="wrap section">
            <header class="section-intro">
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
        <section class="wrap section">
            <header class="section-intro">
                <h2>{{ __('site.home.lessons_heading') }}</h2>
                <p>{{ $lessonTranslation->title }}</p>
                <a class="text-link" href="{{ PublicLessons::url($language) }}">{{ __('site.home.lessons_cta') }}</a>
            </header>
        </section>
    @endif

    @if ($featuredArticles->isNotEmpty())
        <section class="wrap section">
            <header class="section-intro">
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
        <section class="wrap section">
            <header class="section-intro">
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
                                <p class="meta">{{ $item->review->source_label }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($featuredFaqs->isNotEmpty())
        <section class="wrap section">
            <header class="section-intro">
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
