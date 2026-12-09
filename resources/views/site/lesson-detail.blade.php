@extends('site.generated.'.$language->value.'.lesson-shell')

@section('lesson-content')
@php
    $english = $language === \App\Enums\Locale::English;
    $currencyLocale = $english ? 'en_US' : 'vi_VN';
    $unitLabel = $translation?->price_unit_label ?: __('lessons.unit_'.$lesson->price_unit->value);
@endphp
<article class="wrap section {{ $lesson->cover ? 'split' : 'article' }}">
    <div>
        @if ($preview)
            <p class="meta">{{ $english ? 'Private preview' : 'Bản xem trước riêng tư' }} · {{ $lesson->status->value }}</p>
        @endif
        <h1>{{ $translation?->title ?? __('lessons.untitled', locale: $language->value) }}</h1>
        @if ($lesson->price_vnd !== null)
            <p><strong>{{ __('lessons.price', ['amount' => \Illuminate\Support\Number::format($lesson->price_vnd, locale: $currencyLocale), 'unit' => $unitLabel]) }}</strong></p>
        @endif
        @if ($translation?->body)
            <p>{!! nl2br(e($translation->body)) !!}</p>
        @endif
        <section class="note">
            <h2>{{ __('lessons.before_heading') }}</h2>
            <p>{{ __('lessons.before_body') }}</p>
            <div class="trip-actions">
                @if (! $preview && $translation)
                    <a class="button" href="{{ route('site.page', ['locale' => $language->value, 'page' => $language->contactPage(), 'service' => 'lessons'], absolute: false) }}">{{ __('lessons.request') }}</a>
                @endif
                <a class="text-link" href="{{ \App\Services\PublicRentals::indexUrl($language) }}">{{ __('lessons.explore_rentals') }}</a>
                <a class="text-link" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('lessons.explore_tours') }}</a>
            </div>
            @if (! $preview && $translation)
                @include('site.direct-contact-cta', [
                    'language' => $language,
                    'serviceTitle' => $translation->title,
                    'publicUrl' => url(\App\Services\PublicLessons::url($language)),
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
@endsection
