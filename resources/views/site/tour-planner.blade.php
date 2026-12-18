@extends('site.layout')

@php
    use App\Services\PublicTours;
    $oldValue = fn ($key, $default = '') => is_scalar(old($key, $default)) ? old($key, $default) : $default;
    $oldInterests = old('planner_interests');
    $oldInterests = is_array($oldInterests) ? $oldInterests : [];
    $errorStep = match (true) {
        $errors->hasAny(['planner_destination', 'planner_other']) => 1,
        $errors->has('planner_duration') => 2,
        $errors->hasAny(['planner_interests', 'planner_interests.*']) => 3,
        $errors->any() => 4,
        default => 1,
    };
@endphp

@section('content')
<div class="planner-screen">
    <section class="wrap section planner-shell">
        <header class="planner-intro">
            <h1>{{ $pageTitle }}</h1>
            <p>{{ $pageDescription }}</p>
        </header>
        @if (session('inquiry_received'))
            <div class="form-status" role="status">
                <strong>{{ __('planner.success') }}</strong>
                <p>{{ __('inquiry.reference_label', ['reference' => session('inquiry_reference')]) }}</p>
                <a class="text-link" href="{{ \App\Services\PublicTours::indexUrl($language) }}">{{ __('site.nav.tours') }}</a>
            </div>
        @else
            <form class="form planner-form" method="post" action="{{ route('inquiries.store', ['locale' => $language->value]) }}"
                data-tour-planner data-start="{{ $errorStep }}" data-submitting="{{ __('planner.submitting') }}"
                data-contact-hint="{{ __('planner.contact_hint') }}">
                @csrf
                <input type="hidden" name="service" value="tours">
                <input type="hidden" name="planner" value="1">
                <input type="hidden" name="request_id" value="{{ $oldValue('request_id', (string) \Illuminate\Support\Str::uuid()) }}">
                <div class="visually-hidden" aria-hidden="true">
                    <label>{{ __('inquiry.attributes.website') }}
                        <input name="website" tabindex="-1" autocomplete="off">
                    </label>
                </div>

                <ol class="planner-progress" aria-label="{{ __('planner.steps') }}" data-planner-progress hidden>
                    @foreach (['destination', 'duration', 'interests_label', 'contact'] as $label)
                        <li><span>{{ $loop->iteration }}</span>{{ __('planner.'.$label) }}</li>
                    @endforeach
                </ol>

                @if ($errors->any())
                    <div class="form-alert" role="alert">
                        <p>{{ __('inquiry.review_fields') }}</p>
                        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <fieldset class="planner-step" data-planner-step>
                    <legend tabindex="-1">{{ __('planner.choose_destination') }}</legend>
                    <div class="planner-options">
                        @foreach (PublicTours::PLANNER_DESTINATIONS as $choice)
                            <label class="planner-option">
                                <input type="radio" name="planner_destination" value="{{ $choice }}" required @checked($oldValue('planner_destination') === $choice)>
                                <span>{{ __('planner.destinations.'.$choice) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="form-field planner-other" data-planner-other>
                        <label>{{ __('planner.other_destination') }}
                            <input name="planner_other" value="{{ $oldValue('planner_other') }}" maxlength="100"
                                @error('planner_other') aria-invalid="true" @enderror>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="planner-step" data-planner-step>
                    <legend tabindex="-1">{{ __('planner.choose_duration') }}</legend>
                    <div class="planner-options">
                        @foreach (PublicTours::PLANNER_DURATIONS as $choice)
                            <label class="planner-option">
                                <input type="radio" name="planner_duration" value="{{ $choice }}" required @checked((string) $oldValue('planner_duration') === $choice)>
                                <span>{{ __('planner.durations.'.$choice) }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset class="planner-step" data-planner-step>
                    <legend tabindex="-1">{{ __('planner.choose_interests') }}</legend>
                    <p class="meta">{{ __('planner.interest_hint') }}</p>
                    <div class="planner-options">
                        @foreach (PublicTours::PLANNER_INTERESTS as $choice)
                            <label class="planner-option">
                                <input type="checkbox" name="planner_interests[]" value="{{ $choice }}" @checked(in_array($choice, $oldInterests, true))>
                                <span>{{ __('planner.interests.'.$choice) }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset class="planner-step" data-planner-step>
                    <legend tabindex="-1">{{ __('planner.contact') }}</legend>
                    <div class="planner-summary" data-planner-summary hidden>
                        <h2>{{ __('planner.review') }}</h2>
                        <dl>
                            <div><dt>{{ __('planner.destination') }}</dt><dd data-summary="destination"></dd></div>
                            <div><dt>{{ __('planner.duration') }}</dt><dd data-summary="duration"></dd></div>
                            <div data-interest-summary><dt>{{ __('planner.interests_label') }}</dt><dd data-summary="interests"></dd></div>
                        </dl>
                    </div>
                    <div class="form-row">
                        <label>{{ __('inquiry.form.tours.start_date') }}<input type="date" name="start_date" min="{{ now()->toDateString() }}" value="{{ $oldValue('start_date') }}" required></label>
                        <label>{{ __('inquiry.form.tours.party_size') }}<input type="number" name="party_size" min="1" max="20" step="1" value="{{ $oldValue('party_size', 1) }}" required></label>
                    </div>
                    <label>{{ __('inquiry.attributes.riding_format') }}
                        <select name="riding_format" required>
                            <option value="">{{ __('planner.choose_format') }}</option>
                            @foreach (['easy_rider', 'self_riding'] as $format)
                                <option value="{{ $format }}" @selected($oldValue('riding_format') === $format)>{{ __('tours.'.$format) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __('inquiry.attributes.name') }}<input name="name" maxlength="120" autocomplete="name" value="{{ $oldValue('name') }}" required></label>
                    <p class="meta" id="planner-contact-hint">{{ __('planner.contact_hint') }}</p>
                    <div class="form-row">
                        <label>{{ __('inquiry.attributes.email') }}<input type="email" name="email" maxlength="254" autocomplete="email" value="{{ $oldValue('email') }}" aria-describedby="planner-contact-hint"></label>
                        <label>{{ __('inquiry.attributes.phone') }}<input type="tel" name="phone" maxlength="32" autocomplete="tel" value="{{ $oldValue('phone') }}" aria-describedby="planner-contact-hint"></label>
                    </div>
                    <label>{{ __('planner.note') }}<textarea name="message" maxlength="1200" rows="3">{{ $oldValue('message') }}</textarea></label>
                    <label class="consent"><input type="checkbox" name="consent" value="1" required @checked($oldValue('consent'))><span>{{ __('inquiry.consent') }}</span></label>
                    <p class="meta">{{ __('inquiry.manual_confirmation') }}</p>
                </fieldset>
                <p class="visually-hidden" data-step-status data-template="{{ __('planner.progress', ['step' => ':step']) }}" aria-live="polite"></p>
                <div class="planner-actions">
                    <button class="button button-secondary" type="button" data-planner-back hidden>{{ __('planner.back') }}</button>
                    <button class="button" type="button" data-planner-next hidden>{{ __('planner.next') }}</button>
                    <button class="button" type="submit" data-planner-submit>{{ __('planner.send') }}</button>
                </div>
            </form>
        @endif
    </section>
</div>
@endsection

@push('page-scripts')
<script type="module" src="/site-preview/tour-planner.js?v=20261218-134"></script>
@endpush
