@extends('site.layout')

@php
    use App\Enums\PageKey;
    use App\Services\PublicPages;
    use App\Services\PublicTours;
@endphp

@section('content')
    <section class="wrap section catalog">
        <header class="section-intro">
            <h1>{{ __('site.reviews.title') }}</h1>
            <p>{{ __('site.reviews.intro') }}</p>
        </header>

        @if ($results->isEmpty())
            <div class="empty-state">
                <p>{{ __('site.reviews.empty') }}</p>
                <div class="catalog-actions">
                    <a class="button" href="{{ PublicTours::indexUrl($language) }}">{{ __('site.nav.tours') }}</a>
                    <a class="text-link" href="{{ PublicPages::pageUrl($language, PageKey::Contact) }}">{{ __('site.nav.contact') }}</a>
                </div>
            </div>
        @else
            <div class="cards" id="review-results">
                @foreach ($results as $item)
                    <article class="card review-card">
                        <div class="card-body">
                            <p class="meta">
                                {{ $item->review->display_name }}
                                @if ($item->review->rating)
                                    · {{ __('site.reviews.rating', ['rating' => $item->review->rating]) }}
                                @endif
                                @if ($item->review->reviewed_on)
                                    · {{ $item->review->reviewed_on->format('M j, Y') }}
                                @endif
                            </p>
                            <blockquote>“{{ $item->quote }}”</blockquote>
                            @if ($item->review->source_label)
                                <p class="meta">{{ $item->review->source_label }}</p>
                            @endif
                            @if ($item->review->source_url)
                                <a class="text-link" href="{{ $item->review->source_url }}" rel="noopener noreferrer">{{ __('site.reviews.source_link') }}</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($results->hasPages())
                <nav class="catalog-pagination" aria-label="{{ __('site.reviews.pagination') }}">
                    @if ($results->previousPageUrl())
                        <a class="text-link" rel="prev" href="{{ $results->previousPageUrl() }}">{{ __('site.reviews.previous') }}</a>
                    @endif
                    <span>{{ __('site.reviews.page', ['current' => $results->currentPage(), 'last' => $results->lastPage()]) }}</span>
                    @if ($results->nextPageUrl())
                        <a class="text-link" rel="next" href="{{ $results->nextPageUrl() }}">{{ __('site.reviews.next') }}</a>
                    @endif
                </nav>
            @endif
        @endif
    </section>
@endsection
