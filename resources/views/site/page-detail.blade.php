@extends('site.layout')

@php
    use App\Enums\PageKey;
    use App\Services\PublicPages;
    use App\Services\PublicTours;
@endphp

@section('content')
    <article class="wrap section">
        <header class="section-intro">
            <h1>{{ $translation?->title ?: __('site.pages.'.$pageKey->value.'.title') }}</h1>
            @if ($translation?->summary)
                <p>{{ $translation->summary }}</p>
            @endif
        </header>

        @if ($translation && filled($translation->body))
            <div class="prose-content">
                {!! $translation->body !!}
            </div>
        @else
            <div class="empty-state">
                <p>{{ __('site.pages.'.$pageKey->value.'.empty') }}</p>
                <div class="catalog-actions">
                    <a class="button" href="{{ PublicPages::pageUrl($language, PageKey::Contact) }}">{{ __('site.nav.contact') }}</a>
                    <a class="text-link" href="{{ PublicTours::indexUrl($language) }}">{{ __('site.nav.tours') }}</a>
                </div>
            </div>
        @endif
    </article>
@endsection
