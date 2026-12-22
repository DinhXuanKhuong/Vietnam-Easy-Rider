@extends('site.layout')

@section('content')
    <section class="wrap section catalog rental-catalog">
        <header class="section-intro">
            <h1>{{ $pageTitle }}</h1>
            <p>{{ $pageDescription }}</p>
        </header>
        <div class="rental-catalog-tools">
            <details @if ($filters) open @endif>
                <summary id="rental-filter-heading">{{ __('rentals.filters') }}</summary>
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
            </details>
            @include('site.rental-compare')
        </div>
        <div class="rental-results-heading" id="rental-results" tabindex="-1">
            <p class="catalog-count">{{ trans_choice('rentals.count', $results->total()) }}</p>
            <p>{{ __('rentals.price_note') }}</p>
        </div>
        <div class="cards rental-results">
            @forelse ($results as $item)
                @include('site.rental-card', ['item' => $item, 'showAvailability' => true, 'eager' => $loop->first && ! $selected])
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
