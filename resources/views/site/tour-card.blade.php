@php
    $ride = $item->tour;
    $detail = \App\Services\PublicTours::url($language, $item->slug);
    $formattedPrice = app(\App\Support\PriceFormatter::class)->formatTour($ride, $language);
    $duration = $ride->durationLabel($language);
    $routeInTitle = ($compactRoute ?? false) && \Illuminate\Support\Str::containsAll(
        $item->title, [$item->start_location, $item->end_location], ignoreCase: true,
    );
    $guides = ($destinationLinks ?? null)?->get($ride->id) ?? collect();
    $guide = $guides->first(fn ($entry) => filled($item->end_location)
        && \Illuminate\Support\Str::contains($entry->title, $item->end_location, ignoreCase: true)) ?? $guides->first();
    $highlights = $item->highlights
        ? array_slice($item->highlights, 0, 2)
        : $ride->stops->map(fn ($stop) => $stop->translations->first()?->name)->filter()->unique()->take(2)->all();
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
        <{{ $headingTag ?? 'h2' }}><a href="{{ $detail }}">{{ $item->title }}</a></{{ $headingTag ?? 'h2' }}>
        <div class="tour-card-content">
            <p class="catalog-facts">
                <strong class="tabular price-accent">{{ $formattedPrice ?? __('tours.quote') }}</strong>
            </p>
            @unless ($routeInTitle)
                <p class="catalog-route">{{ $item->start_location }} <span aria-hidden="true">→</span><span class="visually-hidden"> / </span> {{ $item->end_location }}</p>
            @endunless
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
            @if ($guide)
                <div class="tour-card-guide">
                    <a href="{{ \App\Services\PublicArticles::url($language, $guide->slug) }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 6C9 4 5 4 2 5v14c3-1 7-1 10 1 3-2 7-2 10-1V5c-3-1-7-1-10 1Zm0 0v14"/>
                        </svg>
                        {{ $guide->title }}
                    </a>
                    @if ($guides->count() > 1)
                        <a href="{{ $detail }}#destination-guides" aria-label="{{ __('destinations.all_for_tour', ['tour' => $item->title]) }}">+{{ $guides->count() - 1 }}</a>
                    @endif
                </div>
            @endif
            <a class="text-link tour-details-link" href="{{ $detail }}" aria-label="{{ __('tours.view_details') }} ({{ $item->title }})">{{ __('tours.view_details') }}</a>
        </div>
    </div>
</article>
