@extends('site.generated.'.$language->value.'.rental-shell')

@section('rental-content')
    <section class="wrap section catalog">
        <header class="section-intro">
            <h1>{{ $pageTitle }}</h1>
            <p>{{ $pageDescription }}</p>
        </header>
        <p class="meta catalog-count">{{ trans_choice('rentals.count', $results->total()) }}</p>
        <div class="cards" id="rental-results">
            @foreach ($results as $item)
                @include('site.rental-card', ['item' => $item])
            @endforeach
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
