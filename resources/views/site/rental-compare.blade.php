<details class="rental-compare" id="rental-compare" @if ($selected) open @endif>
    <summary id="rental-compare-heading">{{ __('rentals.compare') }}</summary>
    <form class="rental-controls" method="get" action="{{ \App\Services\PublicRentals::indexUrl($language) }}#rental-compare">
        @foreach ($filters as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        @foreach (['bike_a' => 'first_bike', 'bike_b' => 'second_bike'] as $key => $label)
            <label>{{ __('rentals.'.$label) }}
                <select name="{{ $key }}" required aria-required="true">
                    <option value="">{{ __('rentals.choose_bike') }}</option>
                    @foreach ($comparisonOptions as $id => $name)
                        <option value="{{ $id }}" @selected(($selected[$key] ?? null) === $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        <button class="button" type="submit">{{ __('rentals.compare_submit') }}</button>
        @if ($selected)
            <a class="text-link" href="{{ \App\Services\PublicRentals::indexUrl($language).($filters ? '?'.http_build_query($filters) : '') }}#rental-compare">{{ __('rentals.clear_comparison') }}</a>
        @endif
    </form>

    @if ($compared->count() === 2)
        <table class="rental-comparison-table">
            <caption class="visually-hidden">{{ __('rentals.compare') }}</caption>
            <thead>
                <tr>
                    <td></td>
                    @foreach ($compared as $bike)
                        <th scope="col"><a href="{{ \App\Services\PublicRentals::url($language, $bike->slug) }}">{{ $bike->title }}</a></th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th scope="row">{{ __('rentals.daily_rate') }}</th>
                    @foreach ($compared as $entry)
                        <td>@include('site.rental-price', ['bike' => $entry->rental])</td>
                    @endforeach
                </tr>
                @foreach (['transmission', 'type', 'engine', 'experience', 'luggage', 'terrain', 'accessories'] as $key)
                    @php
                        $values = $compared->map(fn ($entry) => match ($key) {
                            'transmission' => $entry->rental->transmission ? __('rentals.transmissions.'.$entry->rental->transmission) : null,
                            'type' => $entry->rental->bike_type ? __('rentals.types.'.$entry->rental->bike_type) : null,
                            'engine' => $entry->rental->engine_cc ? $entry->rental->engine_cc.' cc' : null,
                            default => $entry->{$key},
                        });
                    @endphp
                    @if ($values->contains(fn ($value) => filled($value)))
                        <tr>
                            <th scope="row">{{ __('rentals.'.$key) }}</th>
                            @foreach ($values as $value)
                                <td>{{ filled($value) ? $value : __('rentals.unspecified') }}</td>
                            @endforeach
                        </tr>
                    @endif
                @endforeach
                <tr>
                    <td></td>
                    @foreach ($compared as $entry)
                        <td><a class="text-link rental-compare-action" href="{{ \App\Services\PublicRentals::inquiryUrl($language, $entry->rental_id) }}">{{ __('rentals.availability') }}</a></td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    @elseif ($selected)
        <p role="status">{{ __('rentals.compare_invalid') }}</p>
    @endif
</details>
