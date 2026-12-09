@extends('site.layout')

@section('content')
@php($english = $language === \App\Enums\Locale::English)
<article class="wrap section article">
    @if ($preview)
        <p class="meta">{{ $english ? 'Private preview' : 'Bản xem trước riêng tư' }} · {{ $tour->status->value }}</p>
    @else
        <p><a class="text-link" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('tours.all') }}</a></p>
    @endif
    <h1>{{ $pageTitle }}</h1>
    @if ($translation)
        <p>{{ $translation->excerpt }}</p>
        <p>{{ $translation->start_location }} → {{ $translation->end_location }}</p>
    @endif
    <p>{{ $english ? $tour->duration_days.' days / '.$tour->duration_nights.' nights' : $tour->duration_days.' ngày / '.$tour->duration_nights.' đêm' }}</p>
    @if ($tour->price_vnd !== null)
        <p><strong>{{ __('tours.price_'.$tour->price_unit->value, ['amount' => \Illuminate\Support\Number::format($tour->price_vnd, locale: $english ? 'en_US' : 'vi_VN')]) }}</strong></p>
    @endif
    @if ($tour->cover)
        <div class="photo wide-photo">
            @include('site.tour-image', ['image' => $tour->cover, 'eager' => true])
        </div>
    @endif
    @if ($translation?->body)
        <p>{!! nl2br(e($translation->body)) !!}</p>
    @endif
    @if ($tour->days->isNotEmpty())
        <h2>{{ $english ? 'Itinerary' : 'Lịch trình' }}</h2>
        <ol>
            @foreach ($tour->days as $day)
                @php($dayText = $day->translations->firstWhere('locale', '===', $language))
                <li>
                    <strong>{{ $dayText?->title }}</strong>
                    <p>{{ $dayText?->destination }}</p>
                    <p>{{ $dayText?->description }}</p>
                    @if ($day->media)
                        <div class="photo">
                            @include('site.tour-image', ['image' => $day->media])
                        </div>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
    @if ($tour->stops->isNotEmpty())
        <h2>{{ __('tours.stops') }}</h2>
        <ol class="catalog-stops">
            @foreach ($tour->stops as $stop)
                @php($stopText = $stop->translations->firstWhere('locale', '===', $language))
                @if ($stopText)
                    <li>
                        {{ $stopText->name }}
                        @if (! $preview && ($mapUrl = $stop->mapUrl()))
                            <a class="text-link" href="{{ $mapUrl }}" rel="noopener noreferrer" aria-label="{{ __('tours.map').' · '.$stopText->name }}">{{ __('tours.map') }}</a>
                        @endif
                    </li>
                @endif
            @endforeach
        </ol>
    @endif
    @foreach (['included' => $english ? 'Included' : 'Bao gồm', 'excluded' => $english ? 'Excluded' : 'Không bao gồm'] as $field => $heading)
        @if ($translation?->{$field})
            <h2>{{ $heading }}</h2>
            <ul>
                @foreach ($translation->{$field} as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        @endif
    @endforeach
    @if ($tour->gallery->isNotEmpty())
        <section>
            <h2>{{ $english ? 'Gallery' : 'Thư viện ảnh' }}</h2>
            <div class="cards">
                @foreach ($tour->gallery as $photo)
                    <div class="photo">
                        @include('site.tour-image', ['image' => $photo])
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    @if (! $preview && $translation)
        <p><a class="button" href="{{ route('site.page', ['locale' => $language->value, 'page' => $english ? 'contact' : 'lien-he', 'service' => 'tours', 'tour-id' => $tour->id], absolute: false) }}">{{ __('tours.request') }}</a></p>
        @include('site.direct-contact-cta', [
            'language' => $language,
            'serviceTitle' => $translation->title,
            'publicUrl' => url(\App\Services\PublicTours::url($language, $translation->slug)),
        ])
    @endif
</article>
@if ($related->isNotEmpty())
    <section class="wrap section related">
        <h2>{{ __('tours.related') }}</h2>
        <div class="cards">
            @foreach ($related as $item)
                @include('site.tour-card', ['item' => $item, 'headingTag' => 'h3'])
            @endforeach
        </div>
    </section>
@endif
@endsection
