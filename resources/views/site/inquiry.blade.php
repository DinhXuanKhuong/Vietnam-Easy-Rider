<form class="form" id="live-inquiry" method="post" action="{{ route('inquiries.store', ['locale' => app()->getLocale()]) }}">
    <h2>{{ __('inquiry.heading') }}</h2>
    <p>{{ __('inquiry.intro') }}</p>
    @if (session('inquiry_received'))
        <p role="status">
            {{ __('inquiry.success') }}
            @if (session('inquiry_reference'))
                <strong>{{ __('inquiry.reference_label', ['reference' => session('inquiry_reference')]) }}</strong>
            @endif
        </p>
    @endif
    @if ($errors->any())
        <p role="alert">{{ __('inquiry.review_fields') }}</p>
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
        <label>
            {{ __('inquiry.attributes.service') }}
            <select name="service" required>
                @foreach (__('inquiry.services') as $key => $label)
                    @php($requested = old('service', request()->query('service')))
                    <option value="{{ $key }}" @selected($requested === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        @error('service') <p class="field-error">{{ $message }}</p> @enderror
        <label>
            {{ __('inquiry.attributes.name') }}
            <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
        </label>
        @error('name') <p class="field-error">{{ $message }}</p> @enderror
        <p class="meta">{{ __('inquiry.contact_hint') }}</p>
        <label>
            {{ __('inquiry.attributes.email') }}
            <input name="email" value="{{ old('email') }}" type="email" autocomplete="email" maxlength="254">
        </label>
        @error('email') <p class="field-error">{{ $message }}</p> @enderror
        <label>
            {{ __('inquiry.attributes.phone') }}
            <input name="phone" value="{{ old('phone') }}" type="tel" autocomplete="tel" maxlength="32" placeholder="{{ __('inquiry.phone_placeholder') }}">
        </label>
        @error('phone') <p class="field-error">{{ $message }}</p> @enderror
        <label>
            {{ __('inquiry.attributes.start_date') }}
            <input name="start_date" value="{{ old('start_date') }}" type="date">
        </label>
        @error('start_date') <p class="field-error">{{ $message }}</p> @enderror
        <label>
            {{ __('inquiry.attributes.end_date') }}
            <input name="end_date" value="{{ old('end_date') }}" type="date">
        </label>
        @error('end_date') <p class="field-error">{{ $message }}</p> @enderror
        <label>
            {{ __('inquiry.attributes.party_size') }}
            <input name="party_size" value="{{ old('party_size') }}" type="number" min="1" max="20">
        </label>
        @error('party_size') <p class="field-error">{{ $message }}</p> @enderror
        <label>
            {{ __('inquiry.attributes.message') }}
            @php($defaultMessage = ($tourTitle ?? null)
                ? __('inquiry.tour_message', ['tour' => $tourTitle])
                : (($rentalTitle ?? null) ? __('inquiry.rental_message', ['rental' => $rentalTitle]) : ''))
            <textarea name="message" rows="5" maxlength="1200" required>{{ old('message', $defaultMessage) }}</textarea>
        </label>
        @error('message') <p class="field-error">{{ $message }}</p> @enderror
        <label class="consent"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> {{ __('inquiry.consent') }}</label>
        @error('consent') <p class="field-error">{{ $message }}</p> @enderror
        <button class="button" type="submit">{{ __('inquiry.submit') }}</button>
    </fieldset>
</form>
