@extends('site.layout')

@section('content')
@php
    $english = $language === \App\Enums\Locale::English;
    $publishedLabel = $article->published_at?->timezone('Asia/Ho_Chi_Minh')->format($english ? 'M j, Y' : 'd/m/Y');
    $sanitizedBody = $translation?->body ? app(\App\Services\HtmlSanitizer::class)->sanitize($translation->body) : null;
@endphp
<article class="wrap section article">
    @if ($preview)
        <p class="meta">{{ $english ? 'Private preview' : 'Bản xem trước riêng tư' }} · {{ $article->status->value }}</p>
    @else
        <p><a class="text-link" href="{{ \App\Services\PublicArticles::indexUrl($language) }}">{{ __('articles.all') }}</a></p>
    @endif
    @if ($categoryTranslation)
        <p class="meta">
            @if ($preview)
                {{ $categoryTranslation->name }}
            @else
                <a href="{{ \App\Services\PublicArticles::categoryUrl($language, $categoryTranslation->slug) }}">{{ $categoryTranslation->name }}</a>
            @endif
        </p>
    @endif
    <h1>{{ $translation?->title ?? __('articles.untitled', locale: $language->value) }}</h1>
    @if ($translation?->excerpt)
        <p>{{ $translation->excerpt }}</p>
    @endif
    <p class="meta">
        {{ __('articles.by_author', ['author' => $article->authorDisplayName()]) }}
        @if ($publishedLabel)
            · {{ $publishedLabel }}
        @endif
    </p>
    @if ($article->cover)
        <div class="photo wide-photo">
            @include('site.tour-image', ['image' => $article->cover, 'eager' => true, 'publicRoute' => 'media.articles.show'])
        </div>
    @endif
    @if ($sanitizedBody)
        <div class="article-body">
            {!! $sanitizedBody !!}
        </div>
    @endif
    @if (! $preview)
        <section class="note">
            <h2>{{ $english ? 'Ready to ride the Central Highlands?' : 'Sẵn sàng khám phá Tây Nguyên?' }}</h2>
            <div class="trip-actions">
                <a class="button" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('site.home.primary_cta') }}</a>
                <a class="text-link" href="{{ \App\Services\PublicPages::pageUrl($language, \App\Enums\PageKey::Contact) }}">{{ __('site.home.secondary_cta') }}</a>
            </div>
        </section>
    @endif
</article>
@if ($relatedTours->isNotEmpty())
    <section class="wrap section related">
        <h2>{{ __('articles.related_tours') }}</h2>
        <div class="cards">
            @foreach ($relatedTours as $item)
                @include('site.tour-card', ['item' => $item, 'headingTag' => 'h3'])
            @endforeach
        </div>
    </section>
@endif
@if ($relatedRentals->isNotEmpty())
    <section class="wrap section related">
        <h2>{{ __('articles.related_rentals') }}</h2>
        <div class="cards">
            @foreach ($relatedRentals as $item)
                @include('site.rental-card', ['item' => $item, 'headingTag' => 'h3'])
            @endforeach
        </div>
    </section>
@endif
@endsection
