@extends('site.layout')

@php
    $english = $language === \App\Enums\Locale::English;
    $channels = app(\App\Support\DirectContactLinks::class)->forContext(
        $language,
        $tourTitle ?? $rentalTitle ?? null,
    );
    $phone = $channels['phone'];
    $telHref = $channels['tel_href'];
    $email = $channels['email'];
    $mailtoHref = $channels['mailto_href'];
    $address = $channels['address'];
    $directionsUrl = $address === null ? null : 'https://www.google.com/maps/dir/?'.http_build_query([
        'api' => 1,
        'destination' => $address,
    ], '', '&', PHP_QUERY_RFC3986);
    $whatsappBase = $channels['whatsapp_base'];
    $whatsappUrl = $channels['whatsapp_url'];
    $zaloUrl = $channels['zalo_url'];
    $instagramUrl = $channels['instagram_url'];
    $facebookUrl = $channels['facebook_url'];
    $bookingNote = $siteSettings['cta']['booking_note_'.$language->value] ?? null;
@endphp

@section('content')
    <section class="wrap section">
        <header class="section-intro contact-header">
            <p class="eyebrow-tag">{{ $english ? 'Buon Ma Thuot · Central Highlands' : 'Buôn Ma Thuột · Tây Nguyên' }}</p>
            <h1>{{ $translation?->title ?: __('site.contact.title') }}</h1>
            <p>{{ $translation?->summary ?: __('site.contact.description') }}</p>
        </header>

        @if ($translation && filled($translation->body))
            <div class="prose-content contact-lead">
                {!! $translation->body !!}
            </div>
        @endif

        <div class="contact-layout">
            @include('site.inquiry')

            <aside class="contact-aside">
                <div class="aside-card">
                    <h2>{{ __('site.contact.channels_heading') }}</h2>
                    <p class="aside-intro">
                        {{ $english
                            ? 'Reach our local Buon Ma Thuot guides directly for route ideas, dates, and pickup coordination.'
                            : 'Liên hệ trực tiếp với hướng dẫn viên tại Buôn Ma Thuột để trao đổi lộ trình, ngày đi và điểm đón.' }}
                    </p>
                    <ul class="contact-channels contact-channels-light">
                        <li>
                            <span class="channel-label">
                                <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                {{ __('site.contact.phone') }}
                            </span>
                            <a class="tabular" href="{{ $telHref }}">{{ $phone }}</a>
                        </li>
                        @if ($email && $mailtoHref)
                            <li>
                                <span class="channel-label">
                                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                    {{ __('site.contact.email') }}
                                </span>
                                <a href="{{ $mailtoHref }}">{{ $email }}</a>
                            </li>
                        @endif
                        @if ($address)
                            <li>
                                <span class="channel-label">
                                    <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                    {{ __('site.contact.address') }}
                                </span>
                                <span>{{ $address }}</span>
                            </li>
                        @endif
                        <li>
                            <span class="channel-label">
                                <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                WhatsApp
                            </span>
                            <a class="tabular" href="{{ $whatsappUrl }}" rel="noopener noreferrer">{{ $whatsappBase }}</a>
                        </li>
                        <li>
                            <span class="channel-label">
                                <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                                Zalo
                            </span>
                            <a href="{{ $zaloUrl }}" rel="noopener noreferrer">{{ $zaloUrl }}</a>
                        </li>
                        <li>
                            <span class="channel-label">
                                <svg class="ui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/></svg>
                                Instagram
                            </span>
                            <a href="{{ $instagramUrl }}" rel="noopener noreferrer">{{ $instagramUrl }}</a>
                        </li>
                        @if ($facebookUrl)
                            <li>
                                <span class="channel-label">Facebook</span>
                                <a href="{{ $facebookUrl }}" rel="noopener noreferrer">{{ $facebookUrl }}</a>
                            </li>
                        @endif
                    </ul>

                    <div class="aside-quick-buttons">
                        <a class="button button-secondary" href="{{ $whatsappUrl }}" rel="noopener noreferrer">WhatsApp</a>
                        <a class="button button-secondary" href="{{ $zaloUrl }}" rel="noopener noreferrer">Zalo</a>
                        @if ($directionsUrl)
                            <a class="button button-secondary contact-directions" href="{{ $directionsUrl }}" rel="noopener noreferrer">{{ __('site.contact.directions') }}</a>
                        @endif
                    </div>
                </div>

                @if ($bookingNote)
                    <div class="aside-card aside-policy">
                        <h3>{{ $english ? 'Flexible booking policy' : 'Chính sách đặt lịch linh hoạt' }}</h3>
                        <p>{{ $bookingNote }}</p>
                    </div>
                @endif
            </aside>
        </div>
    </section>
@endsection
