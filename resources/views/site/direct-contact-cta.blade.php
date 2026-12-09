@php
    $channels = app(\App\Support\DirectContactLinks::class)->forContext(
        $language,
        $serviceTitle ?? null,
        $publicUrl ?? null,
    );
@endphp
<section class="direct-contact-cta" aria-label="{{ __('site.direct_contact.heading') }}">
    <p class="meta">{{ __('site.direct_contact.heading') }}</p>
    <div class="trip-actions">
        <a class="text-link" href="{{ $channels['whatsapp_url'] }}" rel="noopener noreferrer">{{ __('site.direct_contact.whatsapp') }}</a>
        <a class="text-link" href="{{ $channels['zalo_url'] }}" rel="noopener noreferrer">{{ __('site.direct_contact.zalo') }}</a>
        @if ($channels['tel_href'])
            <a class="text-link" href="{{ $channels['tel_href'] }}">{{ __('site.direct_contact.call', ['phone' => $channels['phone']]) }}</a>
        @endif
        @if ($channels['mailto_href'])
            <a class="text-link" href="{{ $channels['mailto_href'] }}">{{ __('site.direct_contact.email') }}</a>
        @endif
    </div>
</section>
