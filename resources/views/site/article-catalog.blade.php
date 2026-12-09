@extends('site.generated.'.$language->value.'.article-shell')

@section('article-content')
    <section class="wrap section catalog">
        @if ($category)
            <p><a class="text-link" href="{{ $indexUrl }}">{{ __('articles.all') }}</a></p>
        @endif
        <header class="section-intro">
            <h1>{{ $pageTitle }}</h1>
            <p>{{ $pageDescription }}</p>
        </header>
        <form class="catalog-filters" method="get" action="{{ $catalogUrl }}">
            <label class="catalog-search">
                <span>{{ __('articles.search') }}</span>
                <input type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}">
            </label>
            @unless ($category)
                <label>
                    <span>{{ __('articles.category') }}</span>
                    <select name="category">
                        <option value="">{{ __('articles.all_categories') }}</option>
                        @foreach ($categories as $slug => $label)
                            <option value="{{ $slug }}" @selected(($filters['category'] ?? '') === $slug)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endunless
            <div class="catalog-actions">
                <button type="submit" class="button">{{ __('articles.apply') }}</button>
                @if ($filters !== [])
                    <a class="text-link" href="{{ $catalogUrl }}">{{ __('articles.reset') }}</a>
                @endif
            </div>
        </form>
        @if ($categories->isNotEmpty() && ! $category)
            <nav class="destination-links" aria-label="{{ __('articles.category') }}">
                @foreach ($categories as $slug => $label)
                    <a href="{{ \App\Services\PublicArticles::categoryUrl($language, $slug) }}">{{ $label }}</a>
                @endforeach
            </nav>
        @endif
        @if ($results->isEmpty())
            <p>{{ __('articles.empty') }}</p>
            <a class="text-link" href="{{ $catalogUrl }}">{{ __('articles.reset') }}</a>
        @else
            <p class="meta catalog-count">{{ trans_choice('articles.count', $results->total()) }}</p>
            <div class="cards" id="article-results">
                @foreach ($results as $item)
                    @include('site.article-card', ['item' => $item])
                @endforeach
            </div>
        @endif
        @if ($results->hasPages())
            <nav class="catalog-pagination" aria-label="{{ __('articles.pagination') }}">
                @if ($results->previousPageUrl())
                    <a class="text-link" rel="prev" href="{{ $results->previousPageUrl() }}">{{ __('articles.previous') }}</a>
                @endif
                <span>{{ __('articles.page', ['current' => $results->currentPage(), 'last' => $results->lastPage()]) }}</span>
                @if ($results->nextPageUrl())
                    <a class="text-link" rel="next" href="{{ $results->nextPageUrl() }}">{{ __('articles.next') }}</a>
                @endif
            </nav>
        @endif
    </section>
@endsection
