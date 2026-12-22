@php
    $locale = \App\Enums\Locale::from(app()->getLocale());
    $service = $inquiryService ?? 'general';
    $tour = $service === 'tours';
    $rental = $service === 'hire';
    $lesson = $service === 'lessons';
    $selectedTitle = $tour ? ($tourTitle ?? null) : ($rental ? ($rentalTitle ?? null) : ($lessonTitle ?? null));
    $hasSameService = old('service') === $service;
    $oldValue = function (string $field, $default = null) use ($hasSameService) {
        $value = $hasSameService ? old($field, $default) : $default;

        return is_scalar($value) ? $value : $default;
    };
    $serviceFields = $service === 'general' ? [] : __('inquiry.form.'.$service);
@endphp
<div id="inquiry-start">
<nav class="browse-chips inquiry-switcher" aria-label="{{ __('inquiry.attributes.service') }}">
    @foreach (__('inquiry.services') as $key => $label)
        <a class="browse-chip" href="{{ route('site.page', [
            'locale' => $locale->value, 'page' => $locale->contactPage(), 'service' => $key,
            ...($service === $key ? array_filter([
                'tour-id' => $catalogTourId ?? null,
                'rental-id' => $catalogRentalId ?? null,
                'ride' => isset($ridingFormat) ? str_replace('_', '-', $ridingFormat) : null,
                ...($bookingDefaults ?? []),
            ]) : []),
        ], absolute: false) }}#inquiry-start" @if ($service === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<form class="form" id="live-inquiry" method="post" action="{{ route('inquiries.store', ['locale' => app()->getLocale()]) }}">
    <h2>{{ $selectedTitle ?: __('inquiry.heading') }}</h2>
    @if ($selectedTitle)
        @if ($rental && isset($selectedRental))
            @include('site.rental-price', ['bike' => $selectedRental, 'language' => $locale])
        @endif
    @elseif ($tour || $rental)
        <p><a class="text-link" href="{{ $tour ? \App\Services\PublicTours::indexUrl($locale) : \App\Services\PublicRentals::indexUrl($locale) }}">
            {{ $tour ? __('inquiry.choose_tour') : __('inquiry.choose_rental') }}
        </a></p>
    @endif
    @if ($tour && filled($tourStart ?? null) && filled($tourEnd ?? null))
        <p class="meta">{{ __('inquiry.route', ['start' => $tourStart, 'end' => $tourEnd]) }}</p>
    @endif
    @if (! $selectedTitle)
        <p class="form-intro">{{ __('inquiry.intro') }}</p>
    @endif
    @if (session('inquiry_received'))
        <p class="form-status" role="status">
            {{ __('inquiry.success') }}
            @if (session('inquiry_reference'))
                <strong>{{ __('inquiry.reference_label', ['reference' => session('inquiry_reference')]) }}</strong>
            @endif
        </p>
    @endif
    @if ($errors->any())
        <p class="form-alert" role="alert">{{ __('inquiry.review_fields') }}</p>
    @endif
    @csrf
    <input type="hidden" name="service" value="{{ $service }}">
    @foreach (['service', 'tour_id', 'rental_id'] as $contextField)
        @error($contextField) <p class="field-error" role="alert">{{ $message }}</p> @enderror
    @endforeach
    <input type="hidden" name="request_id" value="{{ $oldValue('request_id', (string) \Illuminate\Support\Str::uuid()) }}">
    <div class="visually-hidden" aria-hidden="true">
        <label>
            {{ __('inquiry.attributes.website') }}
            <input type="text" name="website" value="" tabindex="-1" autocomplete="off">
        </label>
    </div>
    @if ($catalogTourId ?? null)
        <input type="hidden" name="tour_id" value="{{ $catalogTourId }}">
    @endif
    @if ($catalogRentalId ?? null)
        <input type="hidden" name="rental_id" value="{{ $catalogRentalId }}">
    @endif
    <fieldset>
        @if ($service !== 'general')
            <div class="form-row">
                @include('site.inquiry-field', ['label' => $serviceFields['start_date'], 'field' => 'start_date', 'type' => 'date'])
                @include('site.inquiry-field', ['label' => $serviceFields['party_size'], 'field' => 'party_size', 'type' => 'number'])
                @if ($rental)
                    @include('site.inquiry-field', ['label' => __('inquiry.attributes.end_date'), 'field' => 'end_date', 'type' => 'date'])
                    @include('site.inquiry-field', ['label' => $serviceFields['pickup'], 'field' => 'pickup', 'type' => 'text'])
                @endif
            </div>
        @endif

        @if ($tour && isset($tourEstimate))
            @include('site.tour-estimate', ['estimateGuests' => $oldValue('party_size', $bookingDefaults['party_size'] ?? '')])
        @endif

        @if ($tour || $lesson)
            @php
                $field = $tour ? 'riding_format' : 'experience';
                $formats = $tour ? ($tourFormats ?? []) : array_keys(__('inquiry.experience'));
                $selected = $oldValue($field, $ridingFormat ?? '');
            @endphp
            @if ($tour)
                <details class="inquiry-extras" @if ($errors->hasAny(['pickup', 'riding_format']) || filled($oldValue('pickup')) || filled($selected)) open @endif>
                    <summary>
                        {{ $locale === \App\Enums\Locale::English ? 'Pickup and riding format' : 'Điểm đón và hình thức di chuyển' }}
                        ({{ __('inquiry.optional') }})
                    </summary>
                    <div class="form-row">
                        @include('site.inquiry-field', ['label' => $serviceFields['pickup'], 'field' => 'pickup', 'type' => 'text'])
            @endif
                    <div class="form-field">
                        <label>
                            <span>{{ __('inquiry.attributes.'.$field) }} <span class="meta">({{ __('inquiry.optional') }})</span></span>
                            <select name="{{ $field }}" @error($field) aria-invalid="true" aria-describedby="error-{{ $field }}" @enderror>
                                <option value="">{{ __('inquiry.no_preference') }}</option>
                                @foreach ($formats as $format)
                                    <option value="{{ $format }}" @selected($selected === $format)>{{ $tour ? __('tours.'.$format) : __('inquiry.experience.'.$format) }}</option>
                                @endforeach
                            </select>
                        </label>
                        @error($field) <p id="error-{{ $field }}" class="field-error">{{ $message }}</p> @enderror
                    </div>
            @if ($tour)
                    </div>
                </details>
            @endif
        @endif

        <div class="form-field">
            <label>
                <span>{{ __('inquiry.attributes.name') }} <span class="meta">({{ __('inquiry.required') }})</span></span>
                <input name="name" value="{{ $oldValue('name') }}" autocomplete="name" maxlength="120" required @error('name') aria-invalid="true" aria-describedby="error-name" @enderror>
            </label>
            @error('name') <p id="error-name" class="field-error">{{ $message }}</p> @enderror
        </div>

        <p class="meta form-hint" id="contact-hint">{{ __('inquiry.contact_hint') }}</p>

        <div class="form-row">
            <div class="form-field">
                <label>
                    {{ __('inquiry.attributes.email') }}
                    <input name="email" value="{{ $oldValue('email') }}" type="email" autocomplete="email" maxlength="254" @error('email') aria-invalid="true" aria-describedby="error-email" @else aria-describedby="contact-hint" @enderror>
                </label>
                @error('email') <p id="error-email" class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label>
                    {{ __('inquiry.attributes.phone') }}
                    <input name="phone" value="{{ $oldValue('phone') }}" type="tel" autocomplete="tel" maxlength="32" placeholder="{{ __('inquiry.phone_placeholder') }}" @error('phone') aria-invalid="true" aria-describedby="error-phone" @else aria-describedby="contact-hint" @enderror>
                </label>
                @error('phone') <p id="error-phone" class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="form-field">
            <label>
                <span>{{ __('inquiry.attributes.message') }} <span class="meta">({{ __('inquiry.required') }})</span></span>
                @php($defaultMessage = ($tourTitle ?? null)
                    ? __('inquiry.tour_message', ['tour' => $tourTitle])
                    : (($rentalTitle ?? null) ? __('inquiry.rental_message', ['rental' => $rentalTitle]) : ''))
                <textarea name="message" rows="4" maxlength="1200" required @error('message') aria-invalid="true" aria-describedby="error-message" @enderror>{{ $oldValue('message', $defaultMessage) }}</textarea>
            </label>
            @error('message') <p id="error-message" class="field-error">{{ $message }}</p> @enderror
        </div>

        <label class="consent"><input type="checkbox" name="consent" value="1" required @checked($oldValue('consent')) @error('consent') aria-invalid="true" aria-describedby="error-consent" @enderror> <span>{{ __('inquiry.consent') }} <span class="meta">({{ __('inquiry.required') }})</span></span></label>
        @error('consent') <p id="error-consent" class="field-error">{{ $message }}</p> @enderror

        @if ($service !== 'general')
            <p class="inquiry-confirmation">{{ __('inquiry.manual_confirmation') }}</p>
        @endif
        <button class="button form-submit" type="submit">{{ __('inquiry.submit') }}</button>
    </fieldset>
</form>
</div>
