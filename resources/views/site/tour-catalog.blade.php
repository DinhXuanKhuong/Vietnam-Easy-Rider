@extends('site.layout')

@php
    $durations = ['1' => __('tours.duration_1'), '2-3' => __('tours.duration_2_3'), '4+' => __('tours.duration_4')];
    $formats = ['easy-rider' => __('tours.easy_rider'), 'self-riding' => __('tours.self_riding')];
    $sorts = ['price' => __('tours.price_first'), 'duration' => __('tours.shortest_first')];
    $currency = app(\App\Support\PriceFormatter::class)->currencyCode($language);
    $resultsUrl = fn (array $query): string => $catalogUrl.($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986)).'#catalog-results';
@endphp

@push('page-scripts')
    <script type="module" src="/site-preview/tour-filters.js?v=20261217-128b"></script>
@endpush

@section('content')
    <section class="wrap section catalog tour-catalog">
        @if ($category)
            <p><a class="text-link" href="{{ $indexUrl }}">{{ __('tours.all') }}</a></p>
        @endif
        <header class="section-intro">
            <h1>{{ $pageTitle }}</h1>
            <p>{{ $pageDescription }}</p>
        </header>
        <div class="tour-filter-bar">
            <div class="tour-quick-filters" role="group" aria-label="{{ __('tours.quick_filters') }}">
                @foreach ($durations as $value => $label)
                    @php
                        $active = ($filters['duration'] ?? '') === (string) $value;
                    @endphp
                    <a class="browse-chip" @if ($active) aria-current="true" @endif
                       href="{{ $resultsUrl($active ? Arr::except($filters, 'duration') : array_replace($filters, ['duration' => $value])) }}">{{ $label }}</a>
                @endforeach
                <a class="browse-chip" @if (isset($filters['priced_only'])) aria-current="true" @endif
                   href="{{ $resultsUrl(isset($filters['priced_only']) ? Arr::except($filters, 'priced_only') : array_replace($filters, ['priced_only' => '1'])) }}">{{ __('tours.priced_only') }}</a>
            </div>

            <details class="tour-filter-panel" data-tour-filters>
                <summary>{{ __('tours.filters') }}</summary>
                <form class="catalog-filters" method="get" action="{{ $resultsUrl([]) }}" data-tour-filters-form>
                    <div class="tour-filter-fields">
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
                                @foreach ($durations as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['duration'] ?? '') === (string) $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>{{ __('tours.sort') }}</span>
                            <select name="sort">
                                <option value="">{{ __('tours.recommended') }}</option>
                                @foreach ($sorts as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['sort'] ?? '') === $value)>{{ $label }}</option>
                                @endforeach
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
                                @foreach ($formats as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['format'] ?? '') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        @foreach (['min_price', 'max_price'] as $bound)
                            <label>
                                <span>{{ __('tours.'.$bound, ['currency' => $currency]) }}</span>
                                <input type="number" name="{{ $bound }}" min="0" max="999999999999" step="1" value="{{ $filters[$bound] ?? '' }}">
                            </label>
                        @endforeach
                        <label class="tour-filter-check">
                            <input type="checkbox" name="priced_only" value="1" @checked(isset($filters['priced_only']))>
                            <span>{{ __('tours.priced_only') }}</span>
                        </label>
                        <p class="tour-duration-note">{{ __('tours.duration_filter_note') }}</p>
                    </div>
                    <div class="catalog-actions">
                        <button type="submit" class="button" data-tour-filter-apply data-initial-label="{{ trans_choice('tours.apply_count', $results->total()) }}"><span aria-live="polite">{{ __('tours.apply') }}</span></button>
                        <a class="text-link" href="{{ $resultsUrl([]) }}">{{ __('tours.reset') }}</a>
                    </div>
                </form>
            </details>
            <dialog class="tour-filter-sheet" aria-labelledby="tour-filter-sheet-title" data-tour-filter-sheet>
                <header class="tour-filter-sheet-header">
                    <h2 id="tour-filter-sheet-title" tabindex="-1">{{ __('tours.filters') }}</h2>
                    <button class="button button-secondary" type="button" data-close-filters>{{ __('tours.close_filters') }}</button>
                </header>
            </dialog>
        </div>

        @if ($filters !== [])
            <div class="tour-active-filters" role="group" aria-label="{{ __('tours.active_filters') }}">
                @foreach ($filters as $key => $value)
                    @php
                        $label = match ($key) {
                            'q' => __('tours.search').': '.$value,
                            'region' => $regions[$value] ?? $value,
                            'category' => $categories[$value] ?? $value,
                            'duration' => $durations[$value],
                            'sort' => $sorts[$value],
                            'format' => $formats[$value],
                            'priced_only' => __('tours.priced_only'),
                            'min_price', 'max_price' => __('tours.'.$key, ['currency' => $currency]).': '.\Illuminate\Support\Number::format($value, locale: $language->value),
                            default => $value,
                        };
                    @endphp
                    <a class="browse-chip" href="{{ $resultsUrl(Arr::except($filters, $key)) }}"
                       aria-label="{{ __('tours.remove_filter', ['filter' => $label]) }}">{{ $label }} <span aria-hidden="true">×</span></a>
                @endforeach
                <a class="text-link tour-clear-filters" href="{{ $resultsUrl([]) }}">{{ __('tours.reset') }}</a>
            </div>
        @endif
        <h2 class="catalog-count" id="catalog-results" tabindex="-1">{{ trans_choice('tours.count', $results->total()) }}</h2>
        @if ($results->isEmpty())
            <p>{{ __('tours.empty') }} {{ __('planner.empty_prompt') }}</p>
            <a class="button" href="{{ \App\Services\PublicTours::plannerUrl($language) }}">{{ __('planner.entry') }}</a>
        @else
            <div class="cards">
                @foreach ($results as $item)
                    @include('site.tour-card', ['item' => $item, 'eager' => $loop->first && $filters === [], 'headingTag' => 'h3'])
                @endforeach
            </div>
        @endif
        @if ($results->hasPages())
            <nav class="catalog-pagination" aria-label="{{ __('tours.pagination') }}">
                @if ($results->previousPageUrl())
                    <a class="text-link" rel="prev" href="{{ $results->previousPageUrl() . '#catalog-results' }}">{{ __('tours.previous') }}</a>
                @endif
                <span>{{ __('tours.page', ['current' => $results->currentPage(), 'last' => $results->lastPage()]) }}</span>
                @if ($results->nextPageUrl())
                    <a class="text-link" rel="next" href="{{ $results->nextPageUrl() . '#catalog-results' }}">{{ __('tours.next') }}</a>
                @endif
            </nav>
        @endif
        @if ($categories->isNotEmpty() && ! $category)
            <nav class="destination-links" aria-label="{{ __('tours.category') }}">
                @foreach ($categories as $slug => $label)
                    <a href="{{ \App\Services\PublicTours::categoryUrl($language, $slug) }}">{{ $label }}</a>
                @endforeach
            </nav>
        @endif
    </section>
@endsection
