@extends('site.generated.'.$language->value.'.rental-shell')

@section('rental-content')
@php
    $english = $language === \App\Enums\Locale::English;
    $currencyLocale = $english ? 'en_US' : 'vi_VN';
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
    @if ($rental->price_vnd !== null)
        <p><strong>{{ __('rentals.price_day', ['amount' => \Illuminate\Support\Number::format($rental->price_vnd, locale: $currencyLocale)]) }}</strong></p>
    @endif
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
    @if ($translation?->specifications)
        <section>
            <h2>{{ __('rentals.specifications') }}</h2>
            <p>{!! nl2br(e($translation->specifications)) !!}</p>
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
                <a class="button" href="{{ route('site.page', ['locale' => $language->value, 'page' => $language->contactPage(), 'service' => 'hire', 'rental-id' => $rental->id], absolute: false) }}">{{ __('rentals.request') }}</a>
            @endif
            <a class="text-link" href="{{ \App\Services\PublicRentals::lessonsUrl($language) }}">{{ __('rentals.explore_lessons') }}</a>
            <a class="text-link" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('rentals.explore_tours') }}</a>
        </div>
        @if (! $preview && $translation)
            @include('site.direct-contact-cta', [
                'language' => $language,
                'serviceTitle' => $translation->title,
                'publicUrl' => url(\App\Services\PublicRentals::url($language, $translation->slug)),
            ])
        @endif
    </section>
</article>
@endsection
