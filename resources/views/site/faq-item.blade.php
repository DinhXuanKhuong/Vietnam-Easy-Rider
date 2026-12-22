@php
    $faqTour = $item->faq->tour;
    $faqTourTranslation = $faqTour?->translation($language);
@endphp

<details class="faq-item">
    <summary>{{ $item->question }}</summary>
    @if ($faqTourTranslation && ($faqLinkBack ?? true))
        @php
            $pricing = app(\App\Support\PriceFormatter::class);
            $rate = $pricing->formatTour($faqTour, $language);
            $total = $pricing->formatTourTotalPerPerson($faqTour, $language);
            $tourUrl = \App\Services\PublicTours::url($language, $faqTourTranslation->slug);
        @endphp
        @if ($rate)
            <p>{{ $rate }}@if ($total)<br>{{ $total }}@endif</p>
            @if ($faqTourTranslation->included)
                <ul>
                    @foreach ($faqTourTranslation->included as $inclusion)
                        <li>{{ $inclusion }}</li>
                    @endforeach
                </ul>
            @endif
        @else
            <p>{{ __('tours.quote') }}</p>
        @endif
        <p><a class="text-link" href="{{ $tourUrl }}">{{ __('tours.view_details') }}</a></p>
    @elseif ($faqTourTranslation)
        <p>{{ __('tours.faq_price_summary') }} <a class="text-link" href="#tour-booking">{{ __('tours.booking_heading') }}</a></p>
    @else
        <p>{{ $item->answer }}</p>
    @endif
</details>
