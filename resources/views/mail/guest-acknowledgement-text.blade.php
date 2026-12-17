{{ __('mail.guest_acknowledgement.greeting', ['name' => $inquiry->name], $locale) }}

{{ __('mail.guest_acknowledgement.received_line', [], $locale) }}

{{ __('mail.guest_acknowledgement.not_confirmed_notice', [], $locale) }}

{{ __('mail.guest_acknowledgement.summary_heading', [], $locale) }}
- {{ __('mail.guest_acknowledgement.fields.reference', [], $locale) }}: {{ $inquiry->public_reference ?? ('#' . $inquiry->id) }}
- {{ __('mail.guest_acknowledgement.fields.service', [], $locale) }}: {{ $serviceLabel }}
@if (! empty($inquiry->snapshot['title']))
- {{ __('mail.guest_acknowledgement.fields.item', [], $locale) }}: {{ $inquiry->snapshot['title'] }}
@endif
@if ($inquiry->start_date || $inquiry->end_date)
- {{ __('mail.guest_acknowledgement.fields.dates', [], $locale) }}: {{ $inquiry->start_date?->toDateString() ?? '-' }}@if ($inquiry->end_date) -> {{ $inquiry->end_date->toDateString() }}@endif
@endif
@if ($inquiry->party_size)
- {{ $inquiry->partySizeLabel() }}: {{ $inquiry->party_size }}
@endif
@foreach ($inquiry->serviceDetails() as $label => $value)
- {{ $label }}: {{ $value }}
@endforeach

{{ __('mail.guest_acknowledgement.next_steps', [], $locale) }}

{{ __('mail.guest_acknowledgement.signoff', [], $locale) }}
