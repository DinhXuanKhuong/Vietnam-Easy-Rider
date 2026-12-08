@php
    $english = $language === \App\Enums\Locale::English;
    $title = $translation?->title ?? ($english ? 'Untitled tour' : 'Tour chưa có tên');
@endphp
<!doctype html>
<html lang="{{ $language->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} | Vietnam Easy Rider</title>
    <link rel="stylesheet" href="{{ asset('site-preview/style.css') }}">
</head>
<body>
<main class="wrap section article" id="main">
    @if ($preview)
        <p class="meta">{{ $english ? 'Private preview' : 'Bản xem trước riêng tư' }} · {{ $tour->status->value }}</p>
    @else
        <p><a class="text-link" href="{{ '/'.$language->value.'/'.\App\Services\PublicTours::section($language).'/' }}">{{ $english ? 'All tours' : 'Tất cả tour' }}</a></p>
    @endif
    <h1>{{ $title }}</h1>
    @if ($translation)
        <p>{{ $translation->excerpt }}</p>
        <p>{{ $translation->start_location }} → {{ $translation->end_location }}</p>
    @endif
    <p>{{ $english ? $tour->duration_days.' days / '.$tour->duration_nights.' nights' : $tour->duration_days.' ngày / '.$tour->duration_nights.' đêm' }}</p>
    @if ($tour->price_vnd !== null)
        <p><strong>{{ \Illuminate\Support\Number::format($tour->price_vnd, locale: $english ? 'en_US' : 'vi_VN') }} VND</strong>
            {{ match ($tour->price_unit) {
                \App\Enums\PriceUnit::Person => $english ? 'per person for the full tour' : 'mỗi người cho trọn tour',
                \App\Enums\PriceUnit::Group => $english ? 'per group for the full tour' : 'mỗi nhóm cho trọn tour',
            } }}
        </p>
    @endif
    @include('site.tour-image', ['image' => $tour->cover, 'eager' => true])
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
                    @include('site.tour-image', ['image' => $day->media])
                </li>
            @endforeach
        </ol>
    @endif
    @if ($tour->stops->isNotEmpty())
        <h2>{{ $english ? 'Stops' : 'Điểm dừng' }}</h2>
        <ol>
            @foreach ($tour->stops as $stop)
                @php($stopText = $stop->translations->firstWhere('locale', '===', $language))
                @if ($stopText)
                    <li>{{ $stopText->name }}</li>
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
    @foreach ($tour->gallery as $photo)
        @include('site.tour-image', ['image' => $photo])
    @endforeach
    @if (! $preview && $translation)
        <p><a class="button" href="{{ route('site.page', ['locale' => $language->value, 'page' => $english ? 'contact' : 'lien-he', 'service' => 'tours', 'tour-slug' => $translation->slug], absolute: false) }}">{{ $english ? 'Ask about this tour' : 'Hỏi về tour này' }}</a></p>
    @endif
</main>
</body>
</html>
