<section class="guide-team" id="guide-team" aria-labelledby="guide-team-title">
    @if ($showTeamPhoto ?? false)
        <figure class="guide-team-photo">
            <img src="/site-preview/media/about-easy-rider-archive.png" alt="{{ __('site.guides.archive_alt') }}" width="604" height="403" loading="lazy" decoding="async">
            <figcaption>{{ __('site.guides.archive_caption') }}</figcaption>
        </figure>
    @endif
    <div class="guide-team-copy">
        <h2 id="guide-team-title">{{ __('site.guides.title') }}</h2>
        <p>{{ __('site.guides.intro') }}</p>
        @if ($showTeamPhoto ?? false)
            <a class="text-link" href="{{ \App\Services\PublicPages::pageUrl($language, \App\Enums\PageKey::About) }}#guide-team">{{ __('site.guides.about') }}</a>
        @endif
    </div>
    @php
        $profiles = collect(config('guides.profiles'))->filter(fn (array $profile) =>
            filled($profile['name'] ?? null) && filled($profile['portrait'] ?? null)
            && filled($profile[$language->value]['bio'] ?? null));
    @endphp
    @if ($profiles->isNotEmpty())
        <div class="guide-profiles">
            @foreach ($profiles as $profile)
                @php($details = $profile[$language->value])
                <article>
                    <img src="{{ $profile['portrait'] }}" alt="{{ __('site.guides.portrait', ['name' => $profile['name']]) }}" width="320" height="320" loading="lazy" decoding="async">
                    <h3>{{ $profile['name'] }}</h3>
                    <p>{{ $details['bio'] }}</p>
                    <dl>
                        @foreach (['languages', 'experience', 'favorite_route'] as $key)
                            @if (filled($details[$key] ?? null))
                                <dt>{{ __('site.guides.'.$key) }}</dt>
                                <dd>{{ $details[$key] }}</dd>
                            @endif
                        @endforeach
                    </dl>
                </article>
            @endforeach
        </div>
    @endif
</section>
