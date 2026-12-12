@extends('site.layout')

@section('content')
@php
    $english = $language === \App\Enums\Locale::English;
    $formattedPrice = app(\App\Support\PriceFormatter::class)->formatTour($tour, $language);
    $bookingUrl = route('site.page', [
        'locale' => $language->value,
        'page' => $language->contactPage(),
        'service' => 'tours',
        'tour-id' => $tour->id,
    ], absolute: false);
@endphp
<article class="wrap section">
    <header class="detail-header">
        @if ($preview)
            <p class="meta">{{ $english ? 'Private preview' : 'Bản xem trước riêng tư' }} · {{ $tour->status->value }}</p>
        @else
            <p class="back-link"><a class="text-link" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('tours.all') }}</a></p>
        @endif

        @if ($translation)
            <p class="route-pill">
                <span class="route-dot" aria-hidden="true"></span>
                <span>{{ $translation->start_location }}</span>
                <span class="route-arrow" aria-hidden="true">→</span>
                <span>{{ $translation->end_location }}</span>
            </p>
        @endif

        <h1>{{ $pageTitle }}</h1>

        @if ($translation?->excerpt)
            <p class="detail-excerpt">{{ $translation->excerpt }}</p>
        @endif

        <div class="route-facts">
            <div>
                <span class="fact-label">{{ $english ? 'Duration' : 'Thời lượng' }}</span>
                <strong class="tabular">{{ $english ? $tour->duration_days.' days / '.$tour->duration_nights.' nights' : $tour->duration_days.' ngày / '.$tour->duration_nights.' đêm' }}</strong>
            </div>
            @if ($tour->distance_km)
                <div>
                    <span class="fact-label">{{ $english ? 'Distance' : 'Quãng đường' }}</span>
                    <strong class="tabular">~{{ $tour->distance_km }} km</strong>
                </div>
            @endif
            @if ($formattedPrice)
                <div>
                    <span class="fact-label">{{ $english ? 'Tour rate' : 'Giá tour' }}</span>
                    <strong class="tabular price-accent">{{ $formattedPrice }}</strong>
                </div>
            @endif
        </div>
        @if (! $preview && $translation)
            <a class="button booking-shortcut" href="{{ $bookingUrl }}">{{ __('tours.request') }}</a>
        @endif
    </header>

    @if ($tour->cover)
        <div class="photo wide-photo">
            @include('site.tour-image', ['image' => $tour->cover, 'eager' => true])
        </div>
    @endif

    <div class="detail-grid">
        <div class="detail-main">
            @if ($translation?->body)
                <section class="detail-section prose-content">
                    <p>{!! nl2br(e($translation->body)) !!}</p>
                </section>
            @endif

            @if ($tour->days->isNotEmpty())
                <section class="detail-section">
                    <h2>{{ $english ? 'Itinerary' : 'Lịch trình' }}</h2>
                    <ol class="itinerary-timeline">
                        @foreach ($tour->days as $day)
                            @php($dayText = $day->translations->firstWhere('locale', '===', $language))
                            <li class="itinerary-day-card">
                                <div class="itinerary-day-head">
                                    <span class="day-badge">{{ $english ? 'Day '.$day->day_number : 'Ngày '.$day->day_number }}</span>
                                    @if ($dayText?->destination)
                                        <span class="day-destination">{{ $dayText->destination }}</span>
                                    @endif
                                </div>
                                <h3>{{ $dayText?->title }}</h3>
                                @if ($dayText?->description)
                                    <p>{{ $dayText->description }}</p>
                                @endif
                                @if ($day->media)
                                    <div class="photo itinerary-photo">
                                        @include('site.tour-image', ['image' => $day->media])
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($tour->stops->isNotEmpty())
                <section class="detail-section">
                    <h2>{{ __('tours.stops') }}</h2>
                    <ol class="catalog-stops stops-grid">
                        @foreach ($tour->stops as $stop)
                            @php($stopText = $stop->translations->firstWhere('locale', '===', $language))
                            @if ($stopText)
                                <li class="stop-chip">
                                    <span class="stop-name">{{ $stopText->name }}</span>
                                    @if (! $preview && ($mapUrl = $stop->mapUrl()))
                                        <a class="text-link" href="{{ $mapUrl }}" rel="noopener noreferrer" aria-label="{{ __('tours.map').' · '.$stopText->name }}">{{ __('tours.map') }}</a>
                                    @endif
                                </li>
                            @endif
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($translation?->included || $translation?->excluded)
                <section class="detail-section inclusions-grid">
                    @foreach (['included' => $english ? 'Included' : 'Bao gồm', 'excluded' => $english ? 'Excluded' : 'Không bao gồm'] as $field => $heading)
                        @if ($translation?->{$field})
                            <div class="inclusion-card inclusion-{{ $field }}">
                                <h2>{{ $heading }}</h2>
                                <ul class="inclusion-list">
                                    @foreach ($translation->{$field} as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </section>
            @endif

            @if ($tour->gallery->isNotEmpty())
                <section class="detail-section">
                    <h2>{{ $english ? 'Gallery' : 'Thư viện ảnh' }}</h2>
                    <div class="cards cards-two">
                        @foreach ($tour->gallery as $photo)
                            <div class="photo gallery-frame">
                                @include('site.tour-image', ['image' => $photo])
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        @if (! $preview && $translation)
            <aside class="detail-sidebar">
                <div class="booking-card">
                    <p class="meta">{{ $english ? 'Private Easy Rider tour' : 'Tour Easy Rider riêng' }}</p>
                    @if ($formattedPrice)
                        <p class="booking-price tabular">{{ $formattedPrice }}</p>
                    @endif
                    <p class="booking-meta">
                        {{ $english ? $tour->duration_days.' days / '.$tour->duration_nights.' nights' : $tour->duration_days.' ngày / '.$tour->duration_nights.' đêm' }}
                        @if ($tour->distance_km)
                            · ~{{ $tour->distance_km }} km
                        @endif
                    </p>
                    <a class="button booking-cta" href="{{ $bookingUrl }}">{{ __('tours.request') }}</a>
                    @include('site.direct-contact-cta', [
                        'language' => $language,
                        'serviceTitle' => $translation->title,
                        'publicUrl' => url(\App\Services\PublicTours::url($language, $translation->slug)),
                    ])
                </div>
            </aside>
        @endif
    </div>
</article>
@if ($related->isNotEmpty())
    <section class="wrap section related">
        <header class="section-heading">
            <h2>{{ __('tours.related') }}</h2>
            <a class="text-link" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('tours.all') }}</a>
        </header>
        <div class="cards">
            @foreach ($related as $item)
                @include('site.tour-card', ['item' => $item, 'headingTag' => 'h3'])
            @endforeach
        </div>
    </section>
@endif
@endsection
