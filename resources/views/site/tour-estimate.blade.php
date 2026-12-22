@push('page-scripts')
    <script type="module" src="/site-preview/tour-estimate.js?v=20261218-133"></script>
@endpush
@php
    $selectedEstimate = $tourEstimate['groups'][(string) $estimateGuests] ?? null;
@endphp
<div class="tour-estimate" data-tour-estimate data-groups="{{ json_encode($tourEstimate['groups'], JSON_THROW_ON_ERROR) }}" data-invalid="{{ __('tours.estimate_invalid') }}">
    <div class="tour-estimate-breakdown" role="status" aria-live="polite" aria-atomic="true">
        <span class="tour-estimate-label">{{ __('tours.estimate_heading') }}</span>
        <strong class="tour-estimate-total tabular" data-estimate-total>{{ $selectedEstimate['total'] ?? '' }}</strong>
        <span class="tour-estimate-formula" data-estimate-formula>{{ $selectedEstimate['formula'] ?? __('tours.estimate_invalid') }}</span>
    </div>
    <p class="meta">
        @if ($tourEstimate['converted']) {{ __('tours.estimate_converted') }} @endif
        {{ __('tours.estimate_confirmation') }}
    </p>
</div>
