<section class="guide-team" id="guide-team" aria-labelledby="guide-team-title">
    @if ($showTeamPhoto ?? false)
        <figure class="guide-team-photo">
            <img src="/site-preview/media/riders-at-overlook.webp"
                 srcset="/site-preview/media/riders-at-overlook-480.webp 480w, /site-preview/media/riders-at-overlook-768.webp 768w, /site-preview/media/riders-at-overlook.webp 960w"
                 sizes="(max-width: 48rem) 100vw, 600px" alt="{{ __('site.home.riders_alt') }}"
                 width="960" height="720" loading="lazy" decoding="async">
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
