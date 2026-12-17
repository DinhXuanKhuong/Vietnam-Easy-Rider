@extends('site.layout')

@section('content')
@php
    $english = $language === \App\Enums\Locale::English;
    $formattedPrice = app(\App\Support\PriceFormatter::class)->formatLesson($lesson, $language, $translation?->price_unit_label);
    if (! $preview && $translation) {
        $bookingUrl = route('site.page', ['locale' => $language->value, 'page' => $language->contactPage(), 'service' => 'lessons'], absolute: false);
        $contactChannels = app(\App\Support\DirectContactLinks::class)->forContext(
            $language, $translation->title, url(\App\Services\PublicLessons::url($language)),
        );
    }
@endphp
<article class="wrap section {{ $lesson->cover ? 'split' : 'article' }}">
    <div>
        @if ($preview)
            <p class="meta">{{ $english ? 'Private preview' : 'Bản xem trước riêng tư' }} · {{ $lesson->status->value }}</p>
        @endif
        <h1>{{ $translation?->title ?? __('lessons.untitled', locale: $language->value) }}</h1>
        @if ($formattedPrice !== null)
            <p class="booking-price price-accent"><strong class="tabular">{{ $formattedPrice }}</strong></p>
        @endif
        @if ($translation?->body)
            <p>{!! nl2br(e($translation->body)) !!}</p>
        @endif
        <section class="note">
            <h2>{{ __('lessons.before_heading') }}</h2>
            <p>{{ __('lessons.before_body') }}</p>
            <div class="trip-actions">
                @if (! $preview && $translation)
                    <a class="button" data-inline-service-booking href="{{ $bookingUrl }}">{{ __('lessons.request') }}</a>
                @endif
                <a class="text-link" href="{{ \App\Services\PublicRentals::indexUrl($language) }}">{{ __('lessons.explore_rentals') }}</a>
                <a class="text-link" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('lessons.explore_tours') }}</a>
            </div>
            @if (! $preview && $translation)
                @include('site.direct-contact-cta', [
                    'language' => $language,
                    'contactChannels' => $contactChannels,
                ])
            @endif
        </section>
    </div>
    @if ($lesson->cover)
        <div class="photo feature-photo">
            @include('site.tour-image', ['image' => $lesson->cover, 'eager' => true, 'publicRoute' => 'media.lessons.show'])
        </div>
    @endif
</article>
@if (! $preview && $translation)
    @include('site.service-actions', [
        'actionRate' => $formattedPrice ?? __('site.service_actions.on_request'),
        'actionLabel' => __('site.service_actions.request_lesson'),
        'bookingUrl' => $bookingUrl,
        'contactChannels' => $contactChannels,
    ])
@endif
@endsection
