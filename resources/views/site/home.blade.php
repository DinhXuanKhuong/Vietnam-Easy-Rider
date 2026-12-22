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
    $headline = ($hero['headline_'.$locale] ?? null) ?: __('site.home.headline');
    $subheadline = ($hero['subheadline_'.$locale] ?? null) ?: __('site.home.subheadline');
    $primaryCta = ($cta['primary_label_'.$locale] ?? null) ?: __('site.home.primary_cta');
    $catalogUrl = PublicTours::indexUrl($language);
    $contactUrl = PublicPages::pageUrl($language, PageKey::Contact);
    $whatsappUrl = app(\App\Support\DirectContactLinks::class)->forContext($language)['whatsapp_url'];
@endphp

@section('content')
    <section class="hero-band">
        <div class="wrap hero-live">
            <div class="hero-live-copy">
                <h1>{{ $headline }}</h1>
                <p class="hero-subheadline">{{ $subheadline }}</p>
                <div class="hero-actions">
                    <a class="button" href="{{ $catalogUrl }}">{{ $primaryCta }}</a>
                    <a class="button button-secondary" href="{{ $whatsappUrl }}" rel="noopener noreferrer">
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 11.5a9 9 0 0 1-13.4 7.9L3 21l1.5-4.6A9 9 0 1 1 21 11.5Z"/>
                            <path d="M8 8c.5 4 3 6.5 7 7l1-2-2-1-1 1-3-3 1-1-1-2Z"/>
                        </svg>
                        {{ __('site.home.whatsapp_cta') }}
                    </a>
                </div>
            </div>
            <figure class="hero-media">
                @if ($heroMedia && $heroMedia->variants !== [])
                    @include('site.tour-image', [
                        'image' => $heroMedia,
                        'preview' => false,
                        'eager' => true,
                        'publicRoute' => 'media.site.show',
                        'sizes' => '(width < 48rem) calc(100vw - 2rem), (width < 80rem) 52vw, 640px',
                    ])
                @else
                    <img src="/{{ PublicPages::HOME_HERO_IMAGE }}"
                         srcset="/site-preview/media/riders-at-overlook-480.webp 480w, /site-preview/media/riders-at-overlook-768.webp 768w, /{{ PublicPages::HOME_HERO_IMAGE }} 960w"
                         sizes="(width < 48rem) calc(100vw - 2rem), (width < 80rem) 52vw, 640px"
                         alt="{{ __('site.home.hero_alt') }}" width="960" height="720" loading="eager" fetchpriority="high" decoding="async">
                @endif
                @if (filled($hero['eyebrow_'.$locale] ?? null))
                    <figcaption>{{ $hero['eyebrow_'.$locale] }}</figcaption>
                @endif
            </figure>
        </div>
    </section>

    <section class="wrap home-picker" aria-labelledby="home-picker-title">
        <div class="home-picker-intro">
            <h2 id="home-picker-title">{{ __('site.home.picker_heading') }}</h2>
            <a class="text-link planner-entry" href="{{ \App\Services\PublicTours::plannerUrl($language) }}">{{ __('planner.entry') }}</a>
        </div>
        <form class="home-picker-form" method="get" action="{{ $catalogUrl }}">
            <label>
                <span>{{ __('tours.destination') }}</span>
                <select name="destination">
                    <option value="">{{ __('tours.any_destination') }}</option>
                    @foreach ($tourDestinations as $destination)
                        <option value="{{ $destination }}">{{ $destination }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>{{ __('tours.duration') }}</span>
                <select name="duration">
                    <option value="">{{ __('tours.any_duration') }}</option>
                    @foreach (['1' => 'duration_1', '2-3' => 'duration_2_3', '4+' => 'duration_4'] as $value => $label)
                        <option value="{{ $value }}">{{ __('tours.'.$label) }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button" type="submit">{{ __('site.home.picker_cta') }}</button>
        </form>
    </section>

    @if ($featuredTours->isNotEmpty())
        <section class="wrap section home-featured">
            <header class="section-heading">
                <h2>{{ __('site.home.tours_heading') }}</h2>
                <a class="text-link" href="{{ PublicTours::indexUrl($language) }}">{{ __('site.home.tours_all') }}</a>
            </header>
            <div class="cards featured-cards">
                @foreach ($featuredTours as $item)
                    @include('site.tour-card', ['item' => $item, 'headingTag' => 'h3', 'compactRoute' => true])
                @endforeach
            </div>
        </section>
    @endif

    <section class="wrap section home-plan">
        <div class="home-plan-content">
            <header class="section-heading"><h2>{{ __('site.home.riding_heading') }}</h2></header>
            <div class="home-ride-options">
                @foreach (['easy-rider' => 'easy_rider', 'self-riding' => 'self_riding'] as $format => $key)
                    <article class="home-ride-option">
                        <h3><a class="text-link" href="{{ $catalogUrl.'?'.http_build_query(['format' => $format]) }}">{{ __('tours.'.$key) }}</a></h3>
                        <p>{{ __('site.home.'.$key.'_description') }}</p>
                    </article>
                @endforeach
            </div>

            @if ($destinationGuides->isNotEmpty() || $tourDestinations->isNotEmpty())
                <header class="section-heading"><h2>{{ __('site.home.destinations_heading') }}</h2></header>
                @php
                    $guideNames = $destinationGuides->map(fn ($guide) => __('destinations.names.'.$guide->article->destination_key));
                    $guideLocations = $guideNames->map(\App\Support\SearchText::normalize(...));
                @endphp
                <ul class="destination-links home-destinations" data-destination-guides>
                    @foreach ($destinationGuides as $index => $guide)
                        <li><a class="browse-chip" href="{{ \App\Services\PublicArticles::url($language, $guide->slug) }}">{{ $guideNames[$index] }}</a></li>
                    @endforeach
                    @foreach ($tourDestinations as $destination)
                        @unless ($guideLocations->contains(\App\Support\SearchText::normalize($destination)))
                            <li><a class="browse-chip" href="{{ $catalogUrl.'?'.http_build_query(['destination' => $destination]) }}">{{ $destination }}</a></li>
                        @endunless
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section class="wrap section home-team">
        <div class="home-reasons">
            <h2>{{ __('site.home.reasons_heading') }}</h2>
            <ul>
                <li>{{ __('site.home.reason_guides') }}</li>
                <li>{{ __('site.home.reason_booking') }}</li>
                <li>{{ __('site.home.reason_routes') }}</li>
            </ul>
        </div>
        @include('site.guide-team', ['showTeamLink' => true, 'guideIntro' => __('site.home.guides_intro')])
    </section>

    @if ($featuredReviews->isNotEmpty())
        <section class="wrap section section-compact-top" id="featured-guest-reviews">
            <header class="section-heading">
                <h2>{{ __('site.reviews.featured_'.$featuredReviews->first()->review->branch) }}</h2>
                <a class="text-link" href="{{ PublicPages::reviewsUrl($language) }}">{{ __('site.home.reviews_all') }}</a>
            </header>
            <div class="guest-quotes">
                @foreach ($featuredReviews as $item)
                    @include('site.review-card')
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
            <div class="cards featured-cards">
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
        <section class="wrap lesson-banner home-lessons">
            <div>
                <p class="meta">{{ __('site.home.lessons_heading') }}</p>
                <h2>{{ $lessonTranslation->title }}</h2>
                @if ($lessonPrice !== null)
                    <p class="catalog-facts"><strong class="tabular price-accent">{{ $lessonPrice }}</strong></p>
                @endif
            </div>
            <a class="button" href="{{ PublicLessons::url($language) }}">{{ __('site.home.lessons_cta') }}</a>
        </section>
    @endif

    <section class="wrap section section-compact-top">
        <div class="home-story">
            <figure class="vintage-frame">
                <img src="/site-preview/media/about-easy-rider-archive.png" alt="{{ __('site.home.archive_alt') }}" width="604" height="403" loading="lazy" decoding="async">
                <figcaption>{{ __('site.guides.archive_caption') }}</figcaption>
            </figure>
            <div class="home-story-copy">
                <h2>{{ __('site.home.story_heading') }}</h2>
                <p>{{ __('site.home.story_description') }}</p>
                @if ($homePage && filled($homePage->body))
                    <details class="home-story-details">
                        <summary>{{ __('site.home.story_more') }}</summary>
                        <div class="prose-content">{!! $homePage->body !!}</div>
                    </details>
                @endif
                <a class="text-link" href="{{ PublicPages::pageUrl($language, PageKey::About) }}">{{ __('site.home.story_cta') }}</a>
            </div>
        </div>
    </section>

    @if ($featuredArticles->isNotEmpty())
        <section class="wrap section section-compact-top">
            <header class="section-heading">
                <h2>{{ __('site.home.articles_heading') }}</h2>
                <a class="text-link" href="{{ PublicArticles::indexUrl($language) }}">{{ __('site.home.articles_all') }}</a>
            </header>
            <div class="cards home-journal">
                @foreach ($featuredArticles as $item)
                    @include('site.article-card', ['item' => $item, 'headingTag' => 'h3'])
                @endforeach
            </div>
        </section>
    @endif

    @if ($featuredFaqs->isNotEmpty())
        <section class="wrap section section-compact-top home-faq">
            <header class="section-heading">
                <h2>{{ __('site.home.faq_heading') }}</h2>
                <a class="text-link" href="{{ PublicPages::faqUrl($language) }}">{{ __('site.home.faq_all') }}</a>
            </header>
            <div class="faq-list">
                @foreach ($featuredFaqs as $item)
                    @include('site.faq-item')
                @endforeach
            </div>
        </section>
    @endif
    <section class="wrap section home-contact">
        <div>
            <h2>{{ __('site.home.contact_heading') }}</h2>
            <p>{{ __('site.home.contact_description') }}</p>
            <a class="button" href="{{ $contactUrl }}">{{ __('site.home.contact_cta') }}</a>
        </div>
        <img src="/site-preview/media/ride-overlook.webp"
             srcset="/site-preview/media/ride-overlook-mobile.webp 640w, /site-preview/media/ride-overlook.webp 900w"
             sizes="(width < 48rem) calc(100vw - 2rem), (width < 80rem) 50vw, 600px"
             alt="" width="900" height="600" loading="lazy" decoding="async">
    </section>
@endsection
