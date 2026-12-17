@extends('site.layout')

@php
    use App\Enums\Locale;
    use App\Enums\PageKey;
    use App\Services\PublicArticles;
    use App\Services\PublicLessons;
    use App\Services\PublicPages;
    use App\Services\PublicRentals;
    use App\Services\PublicSearch;
    use App\Services\PublicTours;

    $english = $language === Locale::English;
@endphp

@section('content')
    <section class="wrap section catalog">
        <header class="section-intro">
            <h1>{{ __('site.search.title') }}</h1>
            <p>{{ __('site.search.description') }}</p>
        </header>

        <form class="search-bar search-bar-card search-page-form" method="get" action="{{ PublicPages::searchUrl($language) }}">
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
            <section class="search-browse-card" aria-label="{{ __('site.footer.explore') }}">
                <div class="search-browse-head">
                    <h2>{{ $english ? 'Explore by section' : 'Khám phá theo chuyên mục' }}</h2>
                    <p>{{ __('site.search.prompt') }}</p>
                </div>
                <nav class="browse-chips" aria-label="{{ __('site.footer.explore') }}">
                    <a class="browse-chip" href="{{ PublicPages::pageUrl($language, PageKey::About) }}"><span>{{ __('site.nav.about') }}</span><span aria-hidden="true">→</span></a>
                    <a class="browse-chip" href="{{ PublicTours::indexUrl($language) }}"><span>{{ __('site.nav.tours') }}</span><span aria-hidden="true">→</span></a>
                    <a class="browse-chip" href="{{ PublicRentals::indexUrl($language) }}"><span>{{ __('site.nav.rentals') }}</span><span aria-hidden="true">→</span></a>
                    <a class="browse-chip" href="{{ PublicLessons::url($language) }}"><span>{{ __('site.nav.lessons') }}</span><span aria-hidden="true">→</span></a>
                    <a class="browse-chip" href="{{ PublicArticles::indexUrl($language) }}"><span>{{ __('site.nav.blog') }}</span><span aria-hidden="true">→</span></a>
                    <a class="browse-chip" href="{{ PublicPages::faqUrl($language) }}"><span>{{ __('site.footer.faq') }}</span><span aria-hidden="true">→</span></a>
                </nav>
            </section>
        @elseif ($total === 0)
            <div class="empty-state search-empty-card">
                <p>{{ __('site.search.empty', ['query' => $query]) }}</p>
                <div class="browse-chips">
                    <a class="browse-chip" href="{{ PublicPages::searchUrl($language) }}">{{ __('site.search.reset') }}</a>
                    <a class="browse-chip" href="{{ PublicTours::indexUrl($language) }}">{{ __('site.nav.tours') }}</a>
                    <a class="browse-chip" href="{{ PublicRentals::indexUrl($language) }}">{{ __('site.nav.rentals') }}</a>
                </div>
                @if ($suggestions !== [])
                    <h2>{{ $english ? 'Tours and motorbikes to explore' : 'Tour và xe máy bạn có thể khám phá' }}</h2>
                    <ul>
                        @foreach ($suggestions as $suggestion)
                            <li><a class="text-link" href="{{ $suggestion['url'] }}">{{ $suggestion['title'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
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
