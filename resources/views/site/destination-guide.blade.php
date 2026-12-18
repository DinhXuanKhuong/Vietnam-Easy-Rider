@extends('site.layout')

@section('content')
@php
    $sanitizedBody = $translation?->body ? app(\App\Services\HtmlSanitizer::class)->sanitize($translation->body) : null;
@endphp
<article class="wrap section article">
    @if ($preview)
        <p class="meta">{{ __('destinations.preview') }} · {{ $article->status->value }}</p>
    @else
        <p><a class="text-link" href="{{ \App\Services\PublicArticles::indexUrl($language) }}">{{ __('articles.all') }}</a></p>
    @endif
    <header class="section-intro">
        <p class="meta">{{ __('destinations.heading') }}</p>
        <h1>{{ $translation?->title ?? __('articles.untitled') }}</h1>
        @if ($translation?->excerpt)
            <p>{{ $translation->excerpt }}</p>
        @endif
        @if (! $preview && $relatedTours->isNotEmpty())
            <a class="text-link" href="#destination-tours">{{ __('articles.related_tours') }}</a>
        @endif
    </header>
    @if ($article->cover)
        <div class="photo wide-photo">
            @include('site.tour-image', ['image' => $article->cover, 'eager' => true, 'publicRoute' => 'media.articles.show'])
        </div>
    @endif
    @if ($sanitizedBody)
        <div class="article-body">{!! $sanitizedBody !!}</div>
    @endif
    @if (! $preview && $relatedTours->isEmpty())
        <section class="note">
            <h2>{{ __('destinations.ask_title') }}</h2>
            <p>{{ __('destinations.ask_body') }}</p>
            <a class="button" href="{{ \App\Services\PublicTours::plannerUrl($language) }}">{{ __('planner.entry') }}</a>
        </section>
    @endif
</article>
@if (! $preview && $relatedTours->isNotEmpty())
    <section class="wrap section related" id="destination-tours">
        <h2>{{ __('articles.related_tours') }}</h2>
        <div class="cards">
            @foreach ($relatedTours as $item)
                @include('site.tour-card', ['item' => $item, 'headingTag' => 'h3'])
            @endforeach
        </div>
    </section>
@endif
@endsection
