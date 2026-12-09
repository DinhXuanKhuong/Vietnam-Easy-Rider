@extends('site.layout')

@php
    $channels = app(\App\Support\DirectContactLinks::class)->forContext(
        $language,
        $tourTitle ?? $rentalTitle ?? null,
    );
    $phone = $channels['phone'];
    $telHref = $channels['tel_href'];
    $email = $channels['email'];
    $mailtoHref = $channels['mailto_href'];
    $address = $channels['address'];
    $whatsappBase = $channels['whatsapp_base'];
    $whatsappUrl = $channels['whatsapp_url'];
    $zaloUrl = $channels['zalo_url'];
    $instagramUrl = $channels['instagram_url'];
    $facebookUrl = $channels['facebook_url'];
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
                    @if ($email && $mailtoHref)
                        <li><span>{{ __('site.contact.email') }}</span> <a href="{{ $mailtoHref }}">{{ $email }}</a></li>
                    @endif
                    @if ($address)
                        <li><span>{{ __('site.contact.address') }}</span> <span>{{ $address }}</span></li>
                    @endif
                    <li><span>WhatsApp</span> <a href="{{ $whatsappUrl }}" rel="noopener noreferrer">{{ $whatsappBase }}</a></li>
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
