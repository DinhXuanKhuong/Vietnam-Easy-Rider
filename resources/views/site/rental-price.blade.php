@php
    $formatter = app(\App\Support\PriceFormatter::class);
    $rentalPrice = $formatter->formatRental($bike, $language);
@endphp
<div class="rental-price">
    @if ($rentalPrice !== null)
        <strong class="tabular price-accent">{{ $rentalPrice }}</strong>
        <span class="meta rental-price-kind">{{ __($formatter->rentalPriceIsEstimated($bike, $language) ? 'rentals.estimate' : 'rentals.listed') }}</span>
    @else
        <strong>{{ __('rentals.price_request') }}</strong>
    @endif
</div>
