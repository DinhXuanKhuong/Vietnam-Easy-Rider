@extends('site.layout')

@section('content')
@php
    $english = $language === \App\Enums\Locale::English;
    $formattedPrice = app(\App\Support\PriceFormatter::class)->formatTour($tour, $language);
    $estimatedTotal = app(\App\Support\PriceFormatter::class)->formatTourTotalPerPerson($tour, $language);
    $duration = $tour->durationLabel($language);
    if ($tour->duration_nights > 0 && $tour->max_duration_days === null) {
        $duration .= ' / '.trans_choice('tours.nights', $tour->duration_nights);
    }
    $bookingLabel = __($tour->quote_only ? 'tours.ask_quote' : 'tours.request');
    $days = $tour->days->map(fn ($day) => $day->translations->firstWhere('locale', '===', $language));
    $routePoints = $days->pluck('destination')->prepend($translation?->start_location)->filter()->unique()->values();
    $routeUrl = $routePoints->count() > 1 ? 'https://www.google.com/maps/dir/?'.http_build_query([
        'api' => 1,
        'origin' => $routePoints->first().', Vietnam',
        'destination' => $routePoints->last().', Vietnam',
        'waypoints' => $routePoints->slice(1, -1)->take(9)->map(fn ($point) => $point.', Vietnam')->implode('|'),
    ], encoding_type: PHP_QUERY_RFC3986) : null;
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
                <strong class="tabular">{{ $duration }}</strong>
            </div>
            @if ($tour->distance_km)
                <div>
                    <span class="fact-label">{{ $english ? 'Distance' : 'Quãng đường' }}</span>
                    <strong class="tabular">~{{ $tour->distance_km }} km</strong>
                </div>
            @endif
            @if ($formattedPrice || $tour->quote_only)
                <div>
                    <span class="fact-label">{{ $english ? 'Tour rate' : 'Giá tour' }}</span>
                    <strong class="tabular price-accent">{{ $formattedPrice ?? __('tours.quote') }}</strong>
                    @if ($estimatedTotal !== null)
                        <span>{{ $estimatedTotal }}</span>
                    @endif
                </div>
            @endif
        </div>
        @if (! $preview && $translation)
            <a class="button booking-shortcut" href="{{ $bookingUrl }}">{{ $bookingLabel }}</a>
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
                    <h2>{{ __('tours.overview') }}</h2>
                    <p>{!! nl2br(e($translation->body)) !!}</p>
                </section>
            @endif

            @if ($translation?->highlights)
                <section class="detail-section">
                    <h2>{{ __('tours.highlights') }}</h2>
                    <ul class="inclusion-list">
                        @foreach ($translation->highlights as $highlight)
                            <li>{{ $highlight }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (! $preview && $routeUrl)
                <section class="detail-section tour-route-map">
                    <h2>{{ __('tours.route_map') }}</h2>
                    <ol class="catalog-stops">
                        @foreach ($routePoints as $place)
                            <li class="stop-chip">{{ $place }}</li>
                        @endforeach
                    </ol>
                    <p>{{ __('tours.map_note') }}</p>
                    <a class="text-link" href="{{ $routeUrl }}" rel="noopener noreferrer">{{ __('tours.view_route_map') }}</a>
                </section>
            @endif

            @if ($tour->days->isNotEmpty())
                <section class="detail-section">
                    <h2>{{ $english ? 'Itinerary' : 'Lịch trình' }}</h2>
                    @if ($tour->quote_only || $tour->days->contains(fn ($day) => $day->distance_km !== null || $day->riding_minutes !== null))
                        <p>{{ __('tours.itinerary_estimates') }}</p>
                    @endif
                    <ol class="itinerary-timeline">
                        @foreach ($tour->days as $day)
                            @php($dayText = $day->translations->firstWhere('locale', '===', $language))
                            <li class="itinerary-day-card">
                                <div class="itinerary-day-head">
                                    <span class="day-badge">{{ $english ? 'Day '.$day->day_number : 'Ngày '.$day->day_number }}</span>
                                    @if ($dayText?->destination)
                                        <span class="day-destination">@if ($dayText->origin){{ $dayText->origin }} <span aria-hidden="true">→</span> @endif{{ $dayText->destination }}</span>
                                    @endif
                                </div>
                                <h3>{{ $dayText?->title }}</h3>
                                @if ($dayText?->description)
                                    <p>{{ $dayText->description }}</p>
                                @endif
                                @if ($tour->quote_only || $day->distance_km !== null || $day->riding_minutes !== null || $dayText?->meals || $dayText?->accommodation)
                                    <dl class="day-facts">
                                        <div><dt>{{ __('tours.estimated_distance') }}</dt><dd>{{ $day->distance_km === null ? __('tours.to_confirm') : $day->distance_km.' km' }}</dd></div>
                                        <div><dt>{{ __('tours.estimated_riding_time') }}</dt><dd>
                                            @if ($day->riding_minutes === null)
                                                {{ __('tours.to_confirm') }}
                                            @elseif ($day->riding_minutes >= 60)
                                                {{ __('tours.hours_minutes', ['hours' => intdiv($day->riding_minutes, 60), 'minutes' => $day->riding_minutes % 60]) }}
                                            @else
                                                {{ __('tours.minutes', ['minutes' => $day->riding_minutes]) }}
                                            @endif
                                        </dd></div>
                                        <div><dt>{{ __('tours.meals') }}</dt><dd>{{ $dayText?->meals ?? __('tours.to_confirm') }}</dd></div>
                                        <div><dt>{{ __('tours.accommodation') }}</dt><dd>{{ $dayText?->accommodation ?? __('tours.to_confirm') }}</dd></div>
                                    </dl>
                                @endif
                                @if ($day->media)
                                    <figure class="itinerary-figure">
                                        <div class="photo itinerary-photo">
                                            @include('site.tour-image', ['image' => $day->media])
                                        </div>
                                        <figcaption>{{ $day->media->altText($language) }}</figcaption>
                                    </figure>
                                @endif
                            </li>
                        @endforeach
                        @if ($tour->max_duration_days && $translation?->extension)
                            <li class="itinerary-day-card">
                                <span class="day-badge">{{ __('tours.optional_day', ['day' => $tour->max_duration_days]) }}</span>
                                <h3>{{ __('tours.longer_option') }}</h3>
                                <p>{{ $translation->extension }}</p>
                                @if ($tour->cover)
                                    <figure class="itinerary-figure">
                                        <div class="photo itinerary-photo">
                                            @include('site.tour-image', ['image' => $tour->cover])
                                        </div>
                                        <figcaption>{{ $tour->cover->altText($language) }}</figcaption>
                                    </figure>
                                @endif
                            </li>
                        @endif
                    </ol>
                </section>
            @endif

            @if ($tour->quote_only || $days->pluck('accommodation')->filter()->isNotEmpty())
                <section class="detail-section">
                    <h2>{{ __('tours.overnights') }}</h2>
                    <ul class="inclusion-list">
                        @foreach ($days->take($tour->duration_nights) as $dayText)
                            @if ($dayText)
                                <li>{{ $dayText->destination }} · {{ $dayText->accommodation ?? __('tours.to_confirm') }}</li>
                            @endif
                        @endforeach
                    </ul>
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

            @if ($tour->quote_only || $translation?->included || $translation?->excluded)
                <section class="detail-section inclusions-grid">
                    @foreach (['included' => $english ? 'Included' : 'Bao gồm', 'excluded' => $english ? 'Excluded' : 'Không bao gồm'] as $field => $heading)
                        @if ($tour->quote_only || $translation?->{$field})
                            <div class="inclusion-card inclusion-{{ $field }}">
                                <h2>{{ $heading }}</h2>
                                <ul class="inclusion-list">
                                    @forelse (($translation?->{$field} ?? []) as $item)
                                        <li>{{ $item }}</li>
                                    @empty
                                        <li>{{ __('tours.to_confirm') }}</li>
                                    @endforelse
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </section>
            @endif

            <section class="detail-section">
                <h2>{{ __('tours.pricing_groups') }}</h2>
                @if ($tour->easy_rider)
                    <p><strong>{{ __('tours.easy_rider') }}.</strong> {{ __('tours.easy_rider_description') }}</p>
                @endif
                @if ($tour->self_riding)
                    <p><strong>{{ __('tours.self_riding') }}.</strong> {{ __('tours.self_riding_description') }}</p>
                @endif
                @if (! $preview && $tour->easy_rider && $tour->self_riding)
                    <ul class="tour-format-links">
                        <li><a class="text-link" href="{{ $bookingUrl.'&ride=easy-rider' }}">{{ __('tours.ask_format', ['format' => __('tours.easy_rider')]) }}</a></li>
                        <li><a class="text-link" href="{{ $bookingUrl.'&ride=self-riding' }}">{{ __('tours.ask_format', ['format' => __('tours.self_riding')]) }}</a></li>
                    </ul>
                @endif
                @if ($tour->quote_only)
                    <p>{{ __('tours.service_quote') }}</p>
                    <p>{{ __('tours.group_quote') }}</p>
                @endif
            </section>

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
                    <p class="meta">{{ __('tours.pricing_groups') }}</p>
                    @if ($formattedPrice || $tour->quote_only)
                        <p class="booking-price tabular">{{ $formattedPrice ?? __('tours.quote') }}</p>
                    @endif
                    <p class="booking-meta">
                        {{ $duration }}
                        @if ($tour->distance_km)
                            · ~{{ $tour->distance_km }} km
                        @endif
                    </p>
                    <a class="button booking-cta" href="{{ $bookingUrl }}">{{ $bookingLabel }}</a>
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
