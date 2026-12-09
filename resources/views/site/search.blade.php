@extends('site.layout')

@php
    use App\Services\PublicArticles;
    use App\Services\PublicLessons;
    use App\Services\PublicPages;
    use App\Services\PublicRentals;
    use App\Services\PublicSearch;
    use App\Services\PublicTours;
@endphp

@section('content')
    <section class="wrap section catalog">
        <header class="section-intro">
            <h1>{{ __('site.search.title') }}</h1>
            <p>{{ __('site.search.description') }}</p>
        </header>

        <form class="search-bar" method="get" action="{{ PublicPages::searchUrl($language) }}">
            <label>
                <span>{{ __('site.search.label') }}</span>
                <input type="search" name="q" maxlength="{{ PublicSearch::MAX_QUERY_LENGTH }}" value="{{ $query }}" placeholder="{{ __('site.search.placeholder') }}">
            </label>
            <label>
                <span>{{ __('site.search.type_label') }}</span>
                <select name="type">
                    @foreach (PublicSearch::ALLOWED_TYPES as $option)
                        <option value="{{ $option }}" @selected($type === $option)>{{ __('site.search.types.'.$option) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="catalog-actions">
                <button class="button" type="submit">{{ __('site.search.submit') }}</button>
                @if ($query !== '' || $type !== 'all')
                    <a class="text-link" href="{{ PublicPages::searchUrl($language) }}">{{ __('site.search.reset') }}</a>
                @endif
            </div>
        </form>

        @if ($query === '')
            <div class="empty-state">
                <p>{{ __('site.search.prompt') }}</p>
                <nav class="footer-links" aria-label="{{ __('site.footer.explore') }}">
                    <a href="{{ PublicTours::indexUrl($language) }}">{{ __('site.nav.tours') }}</a>
                    <a href="{{ PublicRentals::indexUrl($language) }}">{{ __('site.nav.rentals') }}</a>
                    <a href="{{ PublicLessons::url($language) }}">{{ __('site.nav.lessons') }}</a>
                    <a href="{{ PublicArticles::indexUrl($language) }}">{{ __('site.nav.blog') }}</a>
                    <a href="{{ PublicPages::faqUrl($language) }}">{{ __('site.footer.faq') }}</a>
                </nav>
            </div>
        @elseif ($total === 0)
            <div class="empty-state">
                <p>{{ __('site.search.empty', ['query' => $query]) }}</p>
                <div class="catalog-actions">
                    <a class="text-link" href="{{ PublicPages::searchUrl($language) }}">{{ __('site.search.reset') }}</a>
                    <a class="text-link" href="{{ PublicTours::indexUrl($language) }}">{{ __('site.nav.tours') }}</a>
                    <a class="text-link" href="{{ PublicPages::faqUrl($language) }}">{{ __('site.footer.faq') }}</a>
                </div>
            </div>
        @else
            <p class="meta catalog-count">{{ trans_choice('site.search.count', $total, ['count' => $total]) }}</p>
            <div class="search-groups" id="search-results">
                @foreach ($groups as $groupKey => $groupItems)
                    @if ($groupItems !== [])
                        <section aria-label="{{ __('site.search.types.'.$groupKey) }}">
                            <h2>{{ __('site.search.types.'.$groupKey) }}</h2>
                            <div class="cards">
                                @foreach ($groupItems as $item)
                                    <article class="card catalog-card">
                                        <div class="card-body">
                                            <p class="meta">{{ $item['badge'] }}</p>
                                            <h3><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></h3>
                                            @if ($item['excerpt'] !== '')
                                                <p>{{ $item['excerpt'] }}</p>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endforeach
            </div>
        @endif
    </section>
@endsection
