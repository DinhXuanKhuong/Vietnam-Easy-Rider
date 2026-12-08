<form class="form" id="live-inquiry" method="post" action="{{ route('inquiries.store', ['locale' => app()->getLocale()]) }}">
    <h2>{{ __('inquiry.heading') }}</h2>
    <p>{{ __('inquiry.intro') }}</p>
    @if (session('inquiry_received'))
        <p role="status">{{ __('inquiry.success') }}</p>
    @endif
    @if ($errors->any())
        <p role="alert">{{ __('inquiry.review_fields') }}</p>
    @endif
    @csrf
    <input type="hidden" name="request_id" value="{{ old('request_id', (string) \Illuminate\Support\Str::uuid()) }}">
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
        <label>
            {{ __('inquiry.attributes.email') }}
            <input name="email" value="{{ old('email') }}" type="email" autocomplete="email" maxlength="254" required>
        </label>
        @error('email') <p class="field-error">{{ $message }}</p> @enderror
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
