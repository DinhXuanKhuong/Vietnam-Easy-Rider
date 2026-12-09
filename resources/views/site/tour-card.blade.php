@php
    $ride = $item->tour;
    $detail = \App\Services\PublicTours::url($language, $item->slug);
    $currencyLocale = $language === \App\Enums\Locale::English ? 'en_US' : 'vi_VN';
@endphp
<article class="card catalog-card">
    @if ($ride->cover)
        <a href="{{ $detail }}" tabindex="-1" aria-hidden="true" class="photo">
            @include('site.tour-image', ['image' => $ride->cover, 'preview' => false, 'card' => true])
        </a>
    @endif
    <div class="card-body">
        <p class="meta catalog-route">{{ $item->start_location }} <span aria-hidden="true">→</span><span class="visually-hidden"> / </span> {{ $item->end_location }}</p>
        <{{ $headingTag ?? 'h2' }}><a href="{{ $detail }}">{{ $item->title }}</a></{{ $headingTag ?? 'h2' }}>
        <p>{{ $item->excerpt }}</p>
        <p class="catalog-facts">
            <span>{{ trans_choice('tours.days', $ride->duration_days) }}</span>
            @if ($ride->price_vnd !== null)
                <strong>{{ __('tours.price_'.$ride->price_unit->value, ['amount' => \Illuminate\Support\Number::format($ride->price_vnd, locale: $currencyLocale)]) }}</strong>
            @endif
        </p>
    </div>
</article>
