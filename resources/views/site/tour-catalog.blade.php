@extends('site.layout')

@section('content')
    <section class="wrap section catalog">
        @if ($category)
            <p><a class="text-link" href="{{ $indexUrl }}">{{ __('tours.all') }}</a></p>
        @endif
        <header class="section-intro">
            <h1>{{ $pageTitle }}</h1>
            <p>{{ $pageDescription }}</p>
        </header>
        <details class="tour-filter-panel" @if ($filters !== []) open @endif>
            <summary>{{ __('tours.filters') }}</summary>
            <form class="catalog-filters" method="get" action="{{ $catalogUrl }}">
                <label class="catalog-search">
                    <span>{{ __('tours.search') }}</span>
                    <input type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}">
                </label>
                <label>
                    <span>{{ __('tours.region') }}</span>
                    <select name="region">
                        <option value="">{{ __('tours.all_regions') }}</option>
                        @foreach ($regions as $slug => $label)
                            <option value="{{ $slug }}" @selected(($filters['region'] ?? '') === $slug)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                @unless ($category)
                    <label>
                        <span>{{ __('tours.category') }}</span>
                        <select name="category">
                            <option value="">{{ __('tours.all_categories') }}</option>
                            @foreach ($categories as $slug => $label)
                                <option value="{{ $slug }}" @selected(($filters['category'] ?? '') === $slug)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                @endunless
                <label>
                    <span>{{ __('tours.duration') }}</span>
                    <select name="duration">
                        <option value="">{{ __('tours.any_duration') }}</option>
                        @foreach (['1' => 'duration_1', '2-3' => 'duration_2_3', '4+' => 'duration_4'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['duration'] ?? '') === (string) $value)>{{ __('tours.'.$label) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>{{ __('tours.sort') }}</span>
                    <select name="sort">
                        <option value="">{{ __('tours.recommended') }}</option>
                        <option value="price" @selected(($filters['sort'] ?? '') === 'price')>{{ __('tours.price_first') }}</option>
                        <option value="duration" @selected(($filters['sort'] ?? '') === 'duration')>{{ __('tours.shortest_first') }}</option>
                    </select>
                </label>
                <label>
                    <span>{{ __('tours.destination') }}</span>
                    <select name="destination">
                        <option value="">{{ __('tours.any_destination') }}</option>
                        @foreach ($destinations as $destination)
                            <option value="{{ $destination }}" @selected(($filters['destination'] ?? '') === $destination)>{{ $destination }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>{{ __('tours.format') }}</span>
                    <select name="format">
                        <option value="">{{ __('tours.any_format') }}</option>
                        <option value="easy-rider" @selected(($filters['format'] ?? '') === 'easy-rider')>{{ __('tours.easy_rider') }}</option>
                        <option value="self-riding" @selected(($filters['format'] ?? '') === 'self-riding')>{{ __('tours.self_riding') }}</option>
                    </select>
                </label>
                @php($currency = app(\App\Support\PriceFormatter::class)->currencyCode($language))
                @foreach (['min_price', 'max_price'] as $bound)
                    <label>
                        <span>{{ __('tours.'.$bound, ['currency' => $currency]) }}</span>
                        <input type="number" name="{{ $bound }}" min="0" max="999999999999" step="1" value="{{ $filters[$bound] ?? '' }}">
                    </label>
                @endforeach
                <div class="catalog-actions">
                    <button type="submit" class="button">{{ __('tours.apply') }}</button>
                    @if ($filters !== [])
                        <a class="text-link" href="{{ $catalogUrl }}">{{ __('tours.reset') }}</a>
                    @endif
                </div>
            </form>
        </details>
        @if ($categories->isNotEmpty() && ! $category)
            <nav class="destination-links" aria-label="{{ __('tours.category') }}">
                @foreach ($categories as $slug => $label)
                    <a href="{{ \App\Services\PublicTours::categoryUrl($language, $slug) }}">{{ $label }}</a>
                @endforeach
            </nav>
        @endif
        @if ($results->isEmpty())
            <p>{{ __('tours.empty') }}</p>
            <a class="text-link" href="{{ $catalogUrl }}">{{ __('tours.reset') }}</a>
        @else
            <p class="meta catalog-count">{{ trans_choice('tours.count', $results->total()) }}</p>
            <div class="cards" id="catalog-results">
                @foreach ($results as $item)
                    @include('site.tour-card', ['item' => $item, 'eager' => $loop->first && $filters === []])
                @endforeach
            </div>
        @endif
        @if ($results->hasPages())
            <nav class="catalog-pagination" aria-label="{{ __('tours.pagination') }}">
                @if ($results->previousPageUrl())
                    <a class="text-link" rel="prev" href="{{ $results->previousPageUrl() }}">{{ __('tours.previous') }}</a>
                @endif
                <span>{{ __('tours.page', ['current' => $results->currentPage(), 'last' => $results->lastPage()]) }}</span>
                @if ($results->nextPageUrl())
                    <a class="text-link" rel="next" href="{{ $results->nextPageUrl() }}">{{ __('tours.next') }}</a>
                @endif
            </nav>
        @endif
    </section>
@endsection
