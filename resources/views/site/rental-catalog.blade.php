@extends('site.layout')

@section('content')
    <section class="wrap section catalog">
        <header class="section-intro">
            <h1>{{ $pageTitle }}</h1>
            <p>{{ $pageDescription }}</p>
        </header>
        <div class="rental-catalog-tools">
            <section aria-labelledby="rental-filter-heading">
                <h2 id="rental-filter-heading">{{ __('rentals.filters') }}</h2>
                <form class="rental-controls" method="get" action="{{ \App\Services\PublicRentals::indexUrl($language) }}#rental-results">
                    @foreach ($selected as $key => $id)
                        <input type="hidden" name="{{ $key }}" value="{{ $id }}">
                    @endforeach
                    @foreach (['transmission' => __('rentals.transmissions'), 'type' => __('rentals.types')] as $key => $options)
                        <label>{{ __('rentals.'.$key) }}
                            <select name="{{ $key }}">
                                <option value="">{{ __('rentals.all_options') }}</option>
                                @foreach ($options as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters[$key] ?? null) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                    <label>{{ __('rentals.sort') }}
                        <select name="sort">
                            <option value="">{{ __('rentals.recommended') }}</option>
                            <option value="price" @selected(isset($filters['sort']))>{{ __('rentals.price_low') }}</option>
                        </select>
                    </label>
                    <button class="button" type="submit">{{ __('rentals.apply') }}</button>
                    @if ($filters)
                        <a class="text-link" href="{{ \App\Services\PublicRentals::indexUrl($language).($selected ? '?'.http_build_query($selected) : '') }}#rental-results">{{ __('rentals.reset') }}</a>
                    @endif
                </form>
            </section>
            @include('site.rental-compare')
        </div>
        <p class="meta">{{ __('rentals.price_note') }}</p>
        <p class="meta catalog-count" id="rental-results" tabindex="-1">{{ trans_choice('rentals.count', $results->total()) }}</p>
        <div class="cards">
            @forelse ($results as $item)
                @include('site.rental-card', ['item' => $item, 'showAvailability' => true])
            @empty
                <p>{{ __('rentals.empty') }}</p>
            @endforelse
        </div>
        @if ($results->hasPages())
            <nav class="catalog-pagination" aria-label="{{ __('rentals.pagination') }}">
                @if ($results->previousPageUrl())
                    <a class="text-link" rel="prev" href="{{ $results->previousPageUrl() }}">{{ __('rentals.previous') }}</a>
                @endif
                <span>{{ __('rentals.page', ['current' => $results->currentPage(), 'last' => $results->lastPage()]) }}</span>
                @if ($results->nextPageUrl())
                    <a class="text-link" rel="next" href="{{ $results->nextPageUrl() }}">{{ __('rentals.next') }}</a>
                @endif
            </nav>
        @endif
        <section class="note">
            <h2>{{ __('rentals.before_heading') }}</h2>
            <p>{{ __('rentals.before_body') }}</p>
            <div class="trip-actions">
                <a class="text-link" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('rentals.explore_tours') }}</a>
                <a class="text-link" href="{{ \App\Services\PublicRentals::lessonsUrl($language) }}">{{ __('rentals.explore_lessons') }}</a>
            </div>
        </section>
    </section>
@endsection
