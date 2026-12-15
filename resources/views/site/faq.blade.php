@extends('site.layout')

@php
    use App\Enums\PageKey;
    use App\Services\PublicPages;
@endphp

@section('content')
    <section class="wrap section catalog">
        <header class="section-intro">
            <h1>{{ __('site.faq.title') }}</h1>
            <p>{{ __('site.faq.intro') }}</p>
        </header>

        @if ($groups !== [])
            <nav class="destination-links" aria-label="{{ __('site.faq.title') }}">
                <a href="{{ PublicPages::faqUrl($language) }}" @if ($activeGroup === null) aria-current="page" @endif>{{ __('site.faq.all_groups') }}</a>
                @foreach ($groups as $group)
                    <a href="{{ PublicPages::faqUrl($language, $group) }}" @if ($activeGroup === $group) aria-current="page" @endif>{{ __('site.faq.groups.'.$group->value) }}</a>
                @endforeach
            </nav>
        @endif

        @if ($items->isEmpty())
            <div class="empty-state">
                <p>{{ __('site.faq.empty') }}</p>
                <a class="button" href="{{ PublicPages::pageUrl($language, PageKey::Contact) }}">{{ __('site.faq.contact_cta') }}</a>
            </div>
        @else
            <div class="faq-list" id="faq-results">
                @foreach ($items as $item)
                    <details class="faq-item">
                        <summary>{{ $item->question }}</summary>
                        <p>{{ $item->answer }}</p>
                    </details>
                @endforeach
            </div>
        @endif
    </section>
@endsection
