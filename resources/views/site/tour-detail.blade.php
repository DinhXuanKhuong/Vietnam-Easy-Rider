@extends('site.layout')

@section('content')
@php
    $english = $language === \App\Enums\Locale::English;
    $tourGuides = $destinationLinks->get($tour->id);
    $formattedPrice = app(\App\Support\PriceFormatter::class)->formatTour($tour, $language);
    $duration = $tour->durationLabel($language);
    if ($tour->duration_nights > 0 && $tour->max_duration_days === null) {
        $duration .= ' / '.trans_choice('tours.nights', $tour->duration_nights);
    }
    $bookingLabel = __($formattedPrice === null ? 'tours.ask_quote' : 'tours.request');
    $days = $tour->days->map(fn ($day) => $day->translations->firstWhere('locale', '===', $language));
    $locations = $days->pluck('destination')->prepend($translation?->start_location)->push($translation?->end_location)->filter()->values();
    $routePoints = $locations->filter(fn ($place, $index) => $index === 0 || $locations[$index - 1] !== $place)->values();
    $pendingOvernight = $english ? 'Overnight here, property to be confirmed' : 'Nghỉ đêm tại đây, chỗ ở sẽ xác nhận';
    $dayValue = fn (?string $value): ?string => filled($value) && trim($value) !== __('tours.to_confirm') ? trim($value) : null;
    $hasPendingDetails = $tour->quote_only || $tour->days->contains(function ($day, $index) use ($days, $dayValue, $pendingOvernight, $tour) {
        $text = $days[$index];
        return $day->distance_km === null || $day->riding_minutes === null || $dayValue($text?->meals) === null
            || ($day->day_number <= $tour->duration_nights && in_array($dayValue($text?->accommodation), [null, $pendingOvernight], true));
    });
    $settings = app(\App\Services\SiteSettings::class)->all();
    $bookingNote = ($settings['cta']['booking_note_'.$language->value] ?? null) ?: __('tours.deposit_note');
    $routeUrl = $routePoints->count() > 1 ? 'https://www.google.com/maps/dir/?'.http_build_query([
        'api' => 1,
        'origin' => $routePoints->first().', Vietnam',
        'destination' => $routePoints->last().', Vietnam',
        'waypoints' => $routePoints->slice(1, -1)->take(9)->map(fn ($point) => $point.', Vietnam')->implode('|'),
    ], encoding_type: PHP_QUERY_RFC3986) : null;
    if (! $preview && $translation) {
        $contactChannels = app(\App\Support\DirectContactLinks::class)->forContext(
            $language, $translation->title, url(\App\Services\PublicTours::url($language, $translation->slug)),
        );
    }
    $bookingUrl = route('site.page', [
        'locale' => $language->value,
        'page' => $language->contactPage(),
        'service' => 'tours',
        'tour-id' => $tour->id,
    ], absolute: false);
@endphp
<article class="wrap section tour-detail-page">
    <header class="detail-header">
        <div class="tour-summary">
            @if ($preview)
                <p class="meta">{{ $english ? 'Private preview' : 'Bản xem trước riêng tư' }} ({{ $tour->status->value }})</p>
            @else
                <p class="back-link"><a class="text-link" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('tours.all') }}</a></p>
            @endif
            @if ($translation)
                <p class="route-pill">
                    <span>{{ $translation->start_location }}</span>
                    <span class="route-arrow" aria-hidden="true">→</span>
                    <span class="visually-hidden">{{ $english ? 'to' : 'đến' }}</span>
                    <span>{{ $translation->end_location }}</span>
                </p>
            @endif
        </div>
        <h1>{{ $pageTitle }}</h1>
        <p class="booking-meta">
            <strong class="tabular">{{ $duration }}</strong>
            @if ($tour->distance_km)
                <span>{{ __('tours.card_distance', ['distance' => $tour->distance_km]) }}</span>
            @endif
        </p>
    </header>

    <div class="detail-grid tour-detail-grid">
        <aside class="detail-sidebar tour-booking-sidebar">
            <div class="booking-card" id="tour-booking">
                <h2>{{ __('tours.booking_heading') }}</h2>
                <p class="booking-price tabular">{{ $formattedPrice ?? __('tours.quote') }}</p>
                @if (! $preview && $translation)
                    <form class="tour-booking-form" id="tour-booking-form" action="{{ route('site.page', ['locale' => $language->value, 'page' => $language->contactPage()], absolute: false) }}#inquiry-start" method="get">
                        <input type="hidden" name="service" value="tours">
                        <input type="hidden" name="tour-id" value="{{ $tour->id }}">
                        <label>
                            <span>{{ __('inquiry.form.tours.start_date') }}</span>
                            <input name="start_date" type="date" min="{{ now()->toDateString() }}" value="{{ $bookingDefaults['start_date'] ?? '' }}">
                        </label>
                        <label>
                            <span>{{ __('inquiry.form.tours.party_size') }}</span>
                            <input name="party_size" type="number" min="1" max="20" step="1" inputmode="numeric" value="{{ $bookingDefaults['party_size'] ?? ($tourEstimate ? 1 : '') }}">
                        </label>
                        @if ($tourEstimate)
                            @include('site.tour-estimate', ['estimateGuests' => $bookingDefaults['party_size'] ?? 1])
                        @endif
                        <button class="button booking-cta booking-shortcut" data-inline-service-booking type="submit">{{ $bookingLabel }}</button>
                    </form>
                    <p class="booking-policy">{{ $bookingNote }}</p>
                    @include('site.direct-contact-cta', [
                        'language' => $language,
                        'contactChannels' => $contactChannels,
                    ])
                @endif
            </div>
        </aside>

        @if ($tour->cover)
            <div class="photo tour-detail-cover">
                @include('site.tour-image', ['image' => $tour->cover, 'eager' => true, 'sizes' => '(max-width: 62rem) 100vw, (max-width: 80rem) 60vw, 737px'])
            </div>
        @endif

        <div class="detail-main">
            @if ($translation?->excerpt || $translation?->body)
                <section class="detail-section prose-content">
                    <h2>{{ __('tours.overview') }}</h2>
                    @if ($translation?->excerpt)
                        <p class="detail-excerpt">{{ $translation->excerpt }}</p>
                    @endif
                    @if ($translation?->body !== $translation?->excerpt && filled($translation?->body))
                        <p>{!! nl2br(e($translation->body)) !!}</p>
                    @endif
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
                <section class="detail-section" id="tour-itinerary">
                    <h2>{{ __('tours.itinerary_heading') }}</h2>
                    @if ($tour->days->contains(fn ($day) => $day->distance_km !== null || $day->riding_minutes !== null))
                        <p>{{ __('tours.itinerary_estimates') }}</p>
                    @endif
                    @if ($hasPendingDetails && ! $tour->quote_only)
                        <p class="itinerary-note">{{ __('tours.pending_itinerary_details') }}</p>
                    @endif
                    <ol class="itinerary-timeline">
                        @foreach ($tour->days as $day)
                            @php
                                $dayText = $days[$loop->index];
                                $origin = $dayText?->origin ?: ($loop->first ? $translation?->start_location : $days[$loop->index - 1]?->destination);
                                $destination = $dayText?->destination;
                                $meals = $dayValue($dayText?->meals);
                                $accommodation = $dayValue($dayText?->accommodation);
                                $accommodation = $accommodation === $pendingOvernight ? __('tours.overnight_planned') : $accommodation;
                            @endphp
                            <li class="itinerary-day-card">
                                <details class="itinerary-day" @if ($loop->first) open @endif>
                                    <summary>
                                        <span class="day-badge">{{ __('tours.day_number', ['day' => $day->day_number]) }}</span>
                                        <span class="itinerary-day-label">
                                            @if ($dayText?->title)<strong>{{ $dayText->title }}</strong>@endif
                                            @if ($destination || $origin)
                                                <span class="day-destination">{{ $origin }}@if ($origin && $destination) <span aria-hidden="true">→</span> @endif{{ $destination }}</span>
                                            @endif
                                        </span>
                                    </summary>
                                    <div class="itinerary-day-body">
                                        @if ($dayText?->description)<p>{{ $dayText->description }}</p>@endif
                                        @if ($day->distance_km !== null || $day->riding_minutes !== null || $meals || $accommodation)
                                            <dl class="day-facts">
                                                @if ($day->distance_km !== null)
                                                    <div><dt>{{ __('tours.estimated_distance') }}</dt><dd>{{ $day->distance_km }} km</dd></div>
                                                @endif
                                                @if ($day->riding_minutes !== null)
                                                    <div><dt>{{ __('tours.estimated_riding_time') }}</dt><dd>{{ $day->riding_minutes < 60
                                                        ? __('tours.minutes', ['minutes' => $day->riding_minutes])
                                                        : __('tours.hours_minutes', ['hours' => intdiv($day->riding_minutes, 60), 'minutes' => $day->riding_minutes % 60]) }}</dd></div>
                                                @endif
                                                @if ($meals)<div><dt>{{ __('tours.meals') }}</dt><dd>{{ $meals }}</dd></div>@endif
                                                @if ($accommodation)<div><dt>{{ __('tours.accommodation') }}</dt><dd>{{ $accommodation }}</dd></div>@endif
                                            </dl>
                                        @endif
                                        @if ($day->media)
                                            <figure class="itinerary-figure">
                                                <div class="photo itinerary-photo">
                                                    @include('site.tour-image', ['image' => $day->media])
                                                </div>
                                                @if ($caption = $day->media->altText($language))<figcaption>{{ $caption }}</figcaption>@endif
                                            </figure>
                                        @endif
                                    </div>
                                </details>
                            </li>
                        @endforeach
                        @if ($tour->max_duration_days && $translation?->extension)
                            <li class="itinerary-day-card itinerary-day-optional">
                                <details class="itinerary-day">
                                    <summary>
                                        <span class="day-badge">{{ __('tours.optional_day', ['day' => $tour->max_duration_days]) }}</span>
                                        <span class="itinerary-day-label"><strong>{{ __('tours.longer_option') }}</strong></span>
                                    </summary>
                                    <div class="itinerary-day-body"><p>{{ $translation->extension }}</p></div>
                                </details>
                            </li>
                        @endif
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
                                        <a class="text-link" href="{{ $mapUrl }}" rel="noopener noreferrer" aria-label="{{ __('tours.map').' — '.$stopText->name }}">{{ __('tours.map') }}</a>
                                    @endif
                                </li>
                            @endif
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($tour->quote_only || $translation?->included || $translation?->excluded)
                <section class="detail-section">
                    <div class="inclusions-grid">
                        @foreach (['included' => $english ? 'Included' : 'Bao gồm', 'excluded' => $english ? 'Excluded' : 'Không bao gồm'] as $field => $heading)
                            @if ($translation?->{$field})
                                <div class="inclusion-card inclusion-{{ $field }}">
                                    <h2>{{ $heading }}</h2>
                                    <ul class="inclusion-list">
                                        @foreach ($translation->{$field} as $item)<li>{{ $item }}</li>@endforeach
                                    </ul>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    @if ($tour->quote_only)<p class="itinerary-note">{{ __('tours.pending_quote_details') }}</p>@endif
                </section>
            @endif

            @if ($tour->easy_rider || $tour->self_riding)
                <section class="detail-section">
                    <h2>{{ __('tours.format') }}</h2>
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
                </section>
            @endif

            @if ($tourGuides?->isNotEmpty())
                <section class="detail-section" id="destination-guides" tabindex="-1">
                    <h2>{{ __('destinations.tour_heading') }}</h2>
                    <ul class="tour-format-links">
                        @foreach ($tourGuides as $guide)
                            <li><a class="text-link" href="{{ \App\Services\PublicArticles::url($language, $guide->slug) }}">{{ $guide->title }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($relatedFaqs->isNotEmpty())
                <section class="detail-section">
                    <h2>{{ __('site.faq.title') }}</h2>
                    <div class="faq-list">
                        @foreach ($relatedFaqs as $item)
                            @include('site.faq-item', ['faqLinkBack' => false])
                        @endforeach
                    </div>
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

    </div>
</article>
@if ($tourReviews->isNotEmpty())
    <section class="wrap section section-compact-top" id="tour-guest-reviews">
        <header class="section-heading"><h2>{{ __('site.reviews.this_tour') }}</h2></header>
        <div class="guest-quotes">
            @foreach ($tourReviews as $item)
                @include('site.review-card')
            @endforeach
        </div>
    </section>
@endif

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
@if (! $preview && $translation)
    @include('site.service-actions', [
        'actionRate' => $formattedPrice ?? __('site.service_actions.custom_itinerary'),
        'actionLabel' => __($formattedPrice === null ? 'site.service_actions.get_quote' : 'site.service_actions.request_tour'),
        'bookingForm' => 'tour-booking-form',
        'contactChannels' => $contactChannels,
    ])
@endif
@endsection
