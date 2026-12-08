@if ($publishedTours?->isNotEmpty())
    <section class="wrap section">
        <h2>{{ $tourLanguage === \App\Enums\Locale::English ? 'More tours' : 'Tour khác' }}</h2>
        <ul class="rule-list">
            @foreach ($publishedTours as $publishedTour)
                <li><a href="{{ \App\Services\PublicTours::url($tourLanguage, $publishedTour->slug) }}">{{ $publishedTour->title }}</a></li>
            @endforeach
        </ul>
    </section>
@endif
