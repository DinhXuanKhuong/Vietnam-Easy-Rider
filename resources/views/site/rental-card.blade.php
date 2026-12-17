@php
    $bike = $item->rental;
    $detail = \App\Services\PublicRentals::url($language, $item->slug);
@endphp
<article class="card rental-card catalog-card">
    @if ($bike->cover)
        <a href="{{ $detail }}" tabindex="-1" aria-hidden="true" class="photo">
            @include('site.tour-image', ['image' => $bike->cover, 'preview' => false, 'card' => true, 'publicRoute' => 'media.rentals.show'])
        </a>
    @endif
    <div class="card-body">
        <{{ $headingTag ?? 'h2' }}><a href="{{ $detail }}">{{ $item->title }}</a></{{ $headingTag ?? 'h2' }}>
        @if ($bike->engine_cc || $bike->transmission || $bike->bike_type)
            <ul class="rental-card-specs">
                @if ($bike->engine_cc)<li>{{ $bike->engine_cc }} cc</li>@endif
                @if ($bike->transmission)<li>{{ __('rentals.transmissions.'.$bike->transmission) }}</li>@endif
                @if ($bike->bike_type)<li>{{ __('rentals.types.'.$bike->bike_type) }}</li>@endif
            </ul>
        @elseif ($item->excerpt)
            <p>{{ $item->excerpt }}</p>
        @endif
        @include('site.rental-price', ['bike' => $bike])
        @if ($showAvailability ?? false)
            <a class="button rental-availability" href="{{ \App\Services\PublicRentals::inquiryUrl($language, $bike->id) }}">{{ __('rentals.availability') }}</a>
        @endif
        <a class="text-link" href="{{ $detail }}">{{ __('rentals.details') }}</a>
    </div>
</article>
