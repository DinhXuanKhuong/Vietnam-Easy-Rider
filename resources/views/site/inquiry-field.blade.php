<div class="form-field">
    <label>
        <span>{{ $label }} <span class="meta">({{ __('inquiry.optional') }})</span></span>
        <input name="{{ $field }}" type="{{ $type ?? 'text' }}" value="{{ $oldValue($field, $bookingDefaults[$field] ?? null) }}"
            @if (($type ?? '') === 'number') min="1" max="20" step="1" @endif
            @if (($type ?? '') === 'date') min="{{ now()->toDateString() }}" @endif
            @if ($field === 'pickup') maxlength="180" @endif
            @error($field) aria-invalid="true" aria-describedby="error-{{ $field }}" @enderror>
    </label>
    @error($field) <p id="error-{{ $field }}" class="field-error">{{ $message }}</p> @enderror
</div>
