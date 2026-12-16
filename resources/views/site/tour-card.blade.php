@php
    $ride = $item->tour;
    $detail = \App\Services\PublicTours::url($language, $item->slug);
    $formattedPrice = app(\App\Support\PriceFormatter::class)->formatTour($ride, $language);
@endphp
<article class="card catalog-card">
    @if ($ride->cover)
        <a href="{{ $detail }}" tabindex="-1" aria-hidden="true" class="photo">
            @include('site.tour-image', ['image' => $ride->cover, 'preview' => false, 'card' => true, 'eager' => $eager ?? false])
        </a>
    @endif
    <div class="card-body">
        <p class="meta catalog-route">{{ $item->start_location }} <span aria-hidden="true">→</span><span class="visually-hidden"> / </span> {{ $item->end_location }}</p>
        <{{ $headingTag ?? 'h2' }}><a href="{{ $detail }}">{{ $item->title }}</a></{{ $headingTag ?? 'h2' }}>
        <p>{{ $item->excerpt }}</p>
        @if ($item->highlights)
            <ul class="tour-card-highlights">
                @foreach (array_slice($item->highlights, 0, 2) as $highlight)
                    <li>{{ $highlight }}</li>
                @endforeach
            </ul>
        @endif
        <p class="catalog-facts">
            <span>{{ $ride->durationLabel($language) }}</span>
            @if ($formattedPrice !== null)
                <strong class="tabular price-accent">{{ $formattedPrice }}</strong>
            @elseif ($ride->quote_only)
                <strong class="price-accent">{{ __('tours.quote') }}</strong>
            @endif
        </p>
        <a class="text-link tour-details-link" href="{{ $detail }}" aria-label="{{ __('tours.view_details') }} · {{ $item->title }}">{{ __('tours.view_details') }} <span aria-hidden="true">→</span></a>
    </div>
</article>
