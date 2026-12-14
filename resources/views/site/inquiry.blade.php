<form class="form" id="live-inquiry" method="post" action="{{ route('inquiries.store', ['locale' => app()->getLocale()]) }}">
    <h2>{{ __('inquiry.heading') }}</h2>
    <p class="form-intro">{{ __('inquiry.intro') }}</p>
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
    <input type="hidden" name="request_id" value="{{ old('request_id', (string) \Illuminate\Support\Str::uuid()) }}">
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
        <div class="form-row">
            <div class="form-field">
                <label>
                    {{ __('inquiry.attributes.service') }}
                    <select name="service" required @error('service') aria-invalid="true" aria-describedby="error-service" @enderror>
                        @foreach (__('inquiry.services') as $key => $label)
                            @php($requested = old('service', request()->query('service')))
                            <option value="{{ $key }}" @selected($requested === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                @error('service') <p id="error-service" class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label>
                    {{ __('inquiry.attributes.party_size') }}
                    <input name="party_size" value="{{ old('party_size') }}" type="number" min="1" max="20" @error('party_size') aria-invalid="true" aria-describedby="error-party_size" @enderror>
                </label>
                @error('party_size') <p id="error-party_size" class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="form-field">
            <label>
                {{ __('inquiry.attributes.name') }}
                <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required @error('name') aria-invalid="true" aria-describedby="error-name" @enderror>
            </label>
            @error('name') <p id="error-name" class="field-error">{{ $message }}</p> @enderror
        </div>

        <p class="meta form-hint">{{ __('inquiry.contact_hint') }}</p>

        <div class="form-row">
            <div class="form-field">
                <label>
                    {{ __('inquiry.attributes.email') }}
                    <input name="email" value="{{ old('email') }}" type="email" autocomplete="email" maxlength="254" @error('email') aria-invalid="true" aria-describedby="error-email" @enderror>
                </label>
                @error('email') <p id="error-email" class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label>
                    {{ __('inquiry.attributes.phone') }}
                    <input name="phone" value="{{ old('phone') }}" type="tel" autocomplete="tel" maxlength="32" placeholder="{{ __('inquiry.phone_placeholder') }}" @error('phone') aria-invalid="true" aria-describedby="error-phone" @enderror>
                </label>
                @error('phone') <p id="error-phone" class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="form-row">
            <div class="form-field">
                <label>
                    {{ __('inquiry.attributes.start_date') }}
                    <input name="start_date" value="{{ old('start_date') }}" type="date" @error('start_date') aria-invalid="true" aria-describedby="error-start_date" @enderror>
                </label>
                @error('start_date') <p id="error-start_date" class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="form-field">
                <label>
                    {{ __('inquiry.attributes.end_date') }}
                    <input name="end_date" value="{{ old('end_date') }}" type="date" @error('end_date') aria-invalid="true" aria-describedby="error-end_date" @enderror>
                </label>
                @error('end_date') <p id="error-end_date" class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="form-field">
            <label>
                {{ __('inquiry.attributes.message') }}
                @php($defaultMessage = ($tourTitle ?? null)
                    ? __('inquiry.tour_message', ['tour' => $tourTitle])
                    : (($rentalTitle ?? null) ? __('inquiry.rental_message', ['rental' => $rentalTitle]) : ''))
                @if ($ridingFormat ?? null)
                    @php($defaultMessage .= ' '.__('tours.preferred_format', ['format' => __('tours.'.$ridingFormat)]))
                @endif
                <textarea name="message" rows="4" maxlength="1200" required @error('message') aria-invalid="true" aria-describedby="error-message" @enderror>{{ old('message', $defaultMessage) }}</textarea>
            </label>
            @error('message') <p id="error-message" class="field-error">{{ $message }}</p> @enderror
        </div>

        <label class="consent"><input type="checkbox" name="consent" value="1" required @checked(old('consent')) @error('consent') aria-invalid="true" aria-describedby="error-consent" @enderror> <span>{{ __('inquiry.consent') }}</span></label>
        @error('consent') <p id="error-consent" class="field-error">{{ $message }}</p> @enderror

        <button class="button form-submit" type="submit">{{ __('inquiry.submit') }}</button>
    </fieldset>
</form>
