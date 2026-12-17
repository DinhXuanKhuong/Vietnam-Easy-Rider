@extends('site.layout')

@section('content')
@php
    $english = $language === \App\Enums\Locale::English;
    $prices = app(\App\Support\PriceFormatter::class);
    $formattedPrice = $prices->formatRental($rental, $language);
    if (! $preview && $translation) {
        $bookingUrl = \App\Services\PublicRentals::inquiryUrl($language, $rental->id);
        $contactChannels = app(\App\Support\DirectContactLinks::class)->forContext(
            $language, $translation->title, url(\App\Services\PublicRentals::url($language, $translation->slug)),
        );
    }
@endphp
<article class="wrap section article">
    @if ($preview)
        <p class="meta">{{ $english ? 'Private preview' : 'Bản xem trước riêng tư' }} · {{ $rental->status->value }}</p>
    @else
        <p><a class="text-link" href="{{ \App\Services\PublicRentals::indexUrl($language) }}">{{ __('rentals.all') }}</a></p>
    @endif
    <h1>{{ $translation?->title ?? __('rentals.untitled', locale: $language->value) }}</h1>
    @if ($translation?->excerpt)
        <p>{{ $translation->excerpt }}</p>
    @endif
    <div class="rental-booking-lead">
        @include('site.rental-price', ['bike' => $rental])
        @if (! $preview && $translation)
            <a class="button rental-availability" data-inline-service-booking href="{{ $bookingUrl }}">{{ __('rentals.availability') }}</a>
        @endif
    </div>
    @if ($rental->cover)
        <div class="photo feature-photo bike-photo">
            @include('site.tour-image', ['image' => $rental->cover, 'eager' => true, 'publicRoute' => 'media.rentals.show'])
        </div>
    @endif
    @if ($translation?->body)
        <section>
            <p>{!! nl2br(e($translation->body)) !!}</p>
        </section>
    @endif
    @php
        $facts = array_filter([
            'transmission' => $rental->transmission ? __('rentals.transmissions.'.$rental->transmission) : null,
            'type' => $rental->bike_type ? __('rentals.types.'.$rental->bike_type) : null,
            'engine' => $rental->engine_cc ? $rental->engine_cc.' cc' : null,
            ...($translation?->only(['experience', 'luggage', 'terrain', 'accessories']) ?? []),
        ], fn ($value) => filled($value));
    @endphp
    @if ($facts || $translation?->specifications)
        <section>
            <h2>{{ __('rentals.specifications') }}</h2>
            @if ($facts)
                <dl class="rental-specs">
                    @foreach ($facts as $key => $value)
                        <div><dt>{{ __('rentals.'.$key) }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                </dl>
            @endif
            @if ($translation?->specifications)
                <p>{!! nl2br(e($translation->specifications)) !!}</p>
            @endif
        </section>
    @endif
    @if ($rental->gallery->isNotEmpty())
        <section>
            <h2>{{ __('rentals.gallery') }}</h2>
            <div class="cards">
                @foreach ($rental->gallery as $photo)
                    <div class="photo bike-photo">
                        @include('site.tour-image', ['image' => $photo, 'publicRoute' => 'media.rentals.show'])
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    <section class="note">
        <h2>{{ __('rentals.before_heading') }}</h2>
        <p>{{ __('rentals.before_body') }}</p>
        <div class="trip-actions">
            @if (! $preview && $translation)
                <a class="button" href="{{ $bookingUrl }}">{{ __('rentals.request') }}</a>
            @endif
            <a class="text-link" href="{{ \App\Services\PublicRentals::lessonsUrl($language) }}">{{ __('rentals.explore_lessons') }}</a>
            <a class="text-link" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('rentals.explore_tours') }}</a>
        </div>
        @if (! $preview && $translation)
            @include('site.direct-contact-cta', [
                'language' => $language,
                'contactChannels' => $contactChannels,
            ])
        @endif
    </section>
</article>
@if (! $preview && $translation)
    @include('site.service-actions', [
        'actionRate' => $formattedPrice === null ? __('site.service_actions.on_request') : ($prices->rentalPriceIsEstimated($rental, $language) ? $formattedPrice.' · '.__('rentals.estimate') : $formattedPrice),
        'actionLabel' => __('site.service_actions.request_rental'),
        'bookingUrl' => $bookingUrl,
        'contactChannels' => $contactChannels,
    ])
@endif
@endsection
