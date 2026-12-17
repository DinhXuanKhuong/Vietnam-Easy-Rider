@push('page-scripts')
    <script type="module" src="/site-preview/service-actions.js?v=20261217-130"></script>
@endpush

@push('floating-actions')
    <nav class="service-actions" aria-label="{{ __('site.service_actions.label') }}" data-service-actions hidden>
        <div class="service-actions-booking">
            <span class="service-actions-rate tabular">{{ $actionRate }}</span>
            @if (isset($bookingForm))
                <button type="submit" form="{{ $bookingForm }}" class="button">{{ $actionLabel }}</button>
            @else
                <a href="{{ $bookingUrl }}" class="button">{{ $actionLabel }}</a>
            @endif
        </div>
        <a href="{{ $contactChannels['whatsapp_url'] }}" class="button service-actions-whatsapp" rel="noopener noreferrer">{{ __('site.direct_contact.whatsapp') }}</a>
    </nav>
@endpush
