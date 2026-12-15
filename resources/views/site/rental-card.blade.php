@php
    $bike = $item->rental;
    $detail = \App\Services\PublicRentals::url($language, $item->slug);
    $formattedPrice = app(\App\Support\PriceFormatter::class)->formatRental($bike, $language);
@endphp
<article class="card rental-card catalog-card">
    @if ($bike->cover)
        <a href="{{ $detail }}" tabindex="-1" aria-hidden="true" class="photo">
            @include('site.tour-image', ['image' => $bike->cover, 'preview' => false, 'card' => true, 'publicRoute' => 'media.rentals.show'])
        </a>
    @endif
    <div class="card-body">
        <{{ $headingTag ?? 'h2' }}><a href="{{ $detail }}">{{ $item->title }}</a></{{ $headingTag ?? 'h2' }}>
        @if ($item->excerpt)
            <p>{{ $item->excerpt }}</p>
        @endif
        @if ($formattedPrice !== null)
            <p class="catalog-facts">
                <strong class="tabular price-accent">{{ $formattedPrice }}</strong>
            </p>
        @endif
        <a class="text-link" href="{{ $detail }}">{{ __('rentals.details') }}</a>
    </div>
</article>
