@extends('site.layout')

@php
    $locale = $language->value;
    $contact = $siteSettings['contact'] ?? [];
    $phone = ($contact['phone'] ?? null) ?: '+84 772 219 890';
    $telHref = 'tel:'.preg_replace('/[^+0-9]/', '', $phone);
    $email = $contact['email'] ?? null;
    $address = $contact['address_'.$locale] ?? null;
    $whatsappUrl = ($contact['whatsapp_url'] ?? null) ?: 'https://wa.me/84772219890';
    $zaloUrl = ($contact['zalo_url'] ?? null) ?: 'https://zalo.me/84772219890';
    $instagramUrl = ($contact['instagram_url'] ?? null) ?: 'https://www.instagram.com/vietnam_dalat_easyrider/';
    $facebookUrl = $contact['facebook_url'] ?? null;
@endphp

@section('content')
    <section class="wrap section">
        <header class="section-intro">
            <h1>{{ $translation?->title ?: __('site.contact.title') }}</h1>
            <p>{{ $translation?->summary ?: __('site.contact.description') }}</p>
        </header>

        @if ($translation && filled($translation->body))
            <div class="prose-content">
                {!! $translation->body !!}
            </div>
        @endif

        <div class="contact-layout">
            @include('site.inquiry')

            <aside class="contact-aside">
                <h2>{{ __('site.contact.channels_heading') }}</h2>
                <ul class="contact-channels">
                    <li><span>{{ __('site.contact.phone') }}</span> <a href="{{ $telHref }}">{{ $phone }}</a></li>
                    @if ($email)
                        <li><span>{{ __('site.contact.email') }}</span> <a href="mailto:{{ $email }}">{{ $email }}</a></li>
                    @endif
                    @if ($address)
                        <li><span>{{ __('site.contact.address') }}</span> <span>{{ $address }}</span></li>
                    @endif
                    <li><span>WhatsApp</span> <a href="{{ $whatsappUrl }}" rel="noopener noreferrer">{{ $whatsappUrl }}</a></li>
                    <li><span>Zalo</span> <a href="{{ $zaloUrl }}" rel="noopener noreferrer">{{ $zaloUrl }}</a></li>
                    <li><span>Instagram</span> <a href="{{ $instagramUrl }}" rel="noopener noreferrer">{{ $instagramUrl }}</a></li>
                    @if ($facebookUrl)
                        <li><span>Facebook</span> <a href="{{ $facebookUrl }}" rel="noopener noreferrer">{{ $facebookUrl }}</a></li>
                    @endif
                </ul>
            </aside>
        </div>
    </section>
@endsection
