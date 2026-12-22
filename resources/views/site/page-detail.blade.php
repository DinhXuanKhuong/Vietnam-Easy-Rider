@extends('site.layout')

@php
    use App\Enums\Locale;
    use App\Enums\PageKey;
    use App\Services\PublicPages;
    use App\Services\PublicRentals;
    use App\Services\PublicTours;

    $english = $language === Locale::English;
    $isAbout = $pageKey === PageKey::About;
    $businessContact = in_array($pageKey, [PageKey::Terms, PageKey::Privacy], true)
        ? app(\App\Support\DirectContactLinks::class)->forContext($language)
        : null;
@endphp

@section('content')
    <article class="wrap section">
        <header class="section-intro">
            @if ($isAbout)
                <p class="eyebrow-tag">{{ $english ? 'Est. 2000 in Da Lat · Buon Ma Thuot Branch' : 'Từ Đà Lạt năm 2000 · Chi nhánh Buôn Ma Thuột' }}</p>
            @endif
            <h1>{{ $translation?->title ?: __('site.pages.'.$pageKey->value.'.title') }}</h1>
            @if ($translation?->summary)
                <p>{{ $translation->summary }}</p>
            @endif
        </header>

        @if ($isAbout)
            <div class="about-split">
                <figure class="vintage-frame">
                    <img src="/site-preview/media/about-easy-rider-archive.png" alt="{{ $english ? 'Archival photo of two Vietnam Easy Rider guides carrying passengers on a highway' : 'Ảnh tư liệu hai hướng dẫn viên Vietnam Easy Rider chở khách trên đường' }}" width="604" height="403" loading="eager" fetchpriority="high" decoding="async">
                    <figcaption class="vintage-caption">
                        <span>{{ $english ? 'Vietnam Original Easy Rider · Since 2000' : 'Vietnam Original Easy Rider · Từ năm 2000' }}</span>
                        <span>{{ $english ? 'Da Lat → Buon Ma Thuot' : 'Đà Lạt → Buôn Ma Thuột' }}</span>
                    </figcaption>
                </figure>
                <aside class="about-heritage-card">
                    <p class="eyebrow-tag">{{ $english ? 'Our Heritage' : 'Khởi nguồn di sản' }}</p>
                    <h2>{{ $english ? 'Born on the mountain roads of Da Lat — now closer in Buon Ma Thuot.' : 'Khởi nguồn từ những cung đường đèo Đà Lạt — nay gần hơn tại Buôn Ma Thuột.' }}</h2>
                    <p>
                        {{ $english
                            ? 'Our story began in 2000 with Vietnam Original Dalat Easy Rider (vietnameasyrider.net). Over two decades of guiding travellers down quiet mountain passes and country lanes led us to open our Buon Ma Thuot branch — giving riders a direct, welcoming base right in the coffee capital of the Central Highlands.'
                            : 'Hành trình của chúng tôi bắt đầu từ năm 2000 với Vietnam Original Dalat Easy Rider (vietnameasyrider.net). Hơn hai thập kỷ đồng hành cùng du khách trên những cung đèo và đường quê yên bình đã thôi thúc chúng tôi mở thêm chi nhánh tại Buôn Ma Thuột — giúp bạn dễ dàng khởi hành ngay từ thủ phủ cà phê Tây Nguyên.' }}
                    </p>
                    <a class="heritage-origin-link" href="https://vietnameasyrider.net/" rel="noopener noreferrer">
                        <span>{{ $english ? 'Visit our original Da Lat website (vietnameasyrider.net)' : 'Xem website gốc tại Đà Lạt (vietnameasyrider.net)' }}</span>
                        <span aria-hidden="true">→</span>
                    </a>
                </aside>
            </div>
        @endif

        @if ($translation && filled($translation->body))
            <div @class(['story-card', 'prose-content', 'about-story' => $isAbout])>
                {!! $translation->body !!}
                @if ($businessContact['address'] ?? null)
                    <p>
                        <strong>{{ __('site.contact.address') }}</strong><br>
                        <a href="{{ $businessContact['directions_url'] }}" rel="noopener noreferrer">{{ $businessContact['address'] }}</a>
                    </p>
                @endif
            </div>
            @if ($isAbout)
                <div class="guide-team-about">@include('site.guide-team')</div>
                <div class="about-cta-bar">
                    <a class="button" href="{{ PublicTours::indexUrl($language) }}">{{ __('site.home.primary_cta') }}</a>
                    <a class="button button-secondary" href="{{ PublicRentals::indexUrl($language) }}">{{ __('site.home.rentals_all') }}</a>
                    <a class="text-link" href="{{ PublicPages::pageUrl($language, PageKey::Contact) }}">{{ __('site.home.secondary_cta') }}</a>
                </div>
            @endif
        @else
            <div class="empty-state">
                <p>{{ __('site.pages.'.$pageKey->value.'.empty') }}</p>
                <div class="catalog-actions">
                    <a class="button" href="{{ PublicPages::pageUrl($language, PageKey::Contact) }}">{{ __('site.nav.contact') }}</a>
                    <a class="text-link" href="{{ PublicTours::indexUrl($language) }}">{{ __('site.nav.tours') }}</a>
                </div>
            </div>
        @endif
    </article>
@endsection
