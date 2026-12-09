@php
    $resolvedSeo = $seo ?? app(\App\Support\SeoHead::class)->build([
        'locale' => $language,
        'title' => $pageTitle ?? 'Vietnam Easy Rider',
        'description' => $pageDescription ?? '',
        'indexable' => false,
    ]);
@endphp
<meta name="robots" content="{{ $resolvedSeo['robots'] }}">
<meta name="description" content="{{ $resolvedSeo['description'] }}">
<title>{{ $resolvedSeo['title'] }}</title>
@if (! empty($resolvedSeo['canonical']))
<link rel="canonical" href="{{ $resolvedSeo['canonical'] }}">
@endif
@foreach ($resolvedSeo['hreflangs'] ?? [] as $hreflang => $href)
<link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
@endforeach
<meta property="og:type" content="{{ $resolvedSeo['og']['type'] }}">
<meta property="og:site_name" content="{{ $resolvedSeo['og']['site_name'] }}">
<meta property="og:locale" content="{{ $resolvedSeo['og']['locale'] }}">
<meta property="og:title" content="{{ $resolvedSeo['og']['title'] }}">
<meta property="og:description" content="{{ $resolvedSeo['og']['description'] }}">
@if (! empty($resolvedSeo['og']['url']))
<meta property="og:url" content="{{ $resolvedSeo['og']['url'] }}">
@endif
@if (! empty($resolvedSeo['og']['image']))
<meta property="og:image" content="{{ $resolvedSeo['og']['image'] }}">
@endif
<meta name="twitter:card" content="{{ $resolvedSeo['twitter']['card'] }}">
<meta name="twitter:title" content="{{ $resolvedSeo['twitter']['title'] }}">
<meta name="twitter:description" content="{{ $resolvedSeo['twitter']['description'] }}">
@if (! empty($resolvedSeo['twitter']['image']))
<meta name="twitter:image" content="{{ $resolvedSeo['twitter']['image'] }}">
@endif
@foreach ($resolvedSeo['schemas'] ?? [] as $jsonLd)
<script type="application/ld+json">{!! $jsonLd !!}</script>
@endforeach
