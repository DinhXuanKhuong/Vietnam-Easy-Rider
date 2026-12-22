@php
    $ride = $item->tour;
    $detail = \App\Services\PublicTours::url($language, $item->slug);
    $formattedPrice = app(\App\Support\PriceFormatter::class)->formatTour($ride, $language);
    $duration = $ride->durationLabel($language);
    $routeInTitle = ($compactRoute ?? false) && \Illuminate\Support\Str::containsAll(
        $item->title, [$item->start_location, $item->end_location], ignoreCase: true,
    );
    $guides = ($destinationLinks ?? null)?->get($ride->id) ?? collect();
    $highlights = $item->highlights
        ? array_slice($item->highlights, 0, 2)
        : $ride->stops->map(fn ($stop) => $stop->translations->first()?->name)->filter()->unique()->all();
@endphp
<article class="card catalog-card tour-card">
    @if ($ride->cover)
        <div class="photo tour-card-photo">
            <a href="{{ $detail }}" tabindex="-1" aria-hidden="true">
                @include('site.tour-image', ['image' => $ride->cover, 'preview' => false, 'card' => true, 'eager' => $eager ?? false])
            </a>
            <span class="tour-card-duration">{{ $duration }}</span>
        </div>
    @endif
    <div class="card-body">
        @unless ($routeInTitle)
            <p class="meta catalog-route">{{ $item->start_location }} <span aria-hidden="true">→</span><span class="visually-hidden"> / </span> {{ $item->end_location }}</p>
        @endunless
        <{{ $headingTag ?? 'h2' }}><a href="{{ $detail }}">{{ $item->title }}</a></{{ $headingTag ?? 'h2' }}>
        <ul class="tour-card-specs">
            @unless ($ride->cover)
                <li>{{ $duration }}</li>
            @endunless
            @if ($ride->distance_km)
                <li>{{ __('tours.card_distance', ['distance' => $ride->distance_km]) }}</li>
            @endif
            @if ($ride->easy_rider)
                <li>{{ __('tours.easy_rider') }}</li>
            @endif
            @if ($ride->self_riding)
                <li>{{ __('tours.self_riding') }}</li>
            @endif
        </ul>
        @if ($highlights)
            <ul class="tour-card-highlights" aria-label="{{ __($item->highlights ? 'tours.highlights' : 'tours.stops') }}">
                @foreach ($highlights as $highlight)
                    <li>{{ $highlight }}</li>
                @endforeach
            </ul>
        @else
            <p>{{ $item->excerpt }}</p>
        @endif
        <p class="catalog-facts">
            <strong class="tabular price-accent">{{ $formattedPrice ?? __('tours.quote') }}</strong>
        </p>
        <a class="text-link tour-details-link" href="{{ $detail }}" aria-label="{{ __('tours.view_details') }} — {{ $item->title }}">{{ __('tours.view_details') }}</a>
        @if ($guides->isNotEmpty())
            <ul class="tour-card-highlights" aria-label="{{ __('destinations.heading') }}">
                @foreach ($guides as $guide)
                    <li><a class="text-link" href="{{ \App\Services\PublicArticles::url($language, $guide->slug) }}">{{ $guide->title }}</a></li>
                @endforeach
            </ul>
        @endif
    </div>
</article>
