{{ __('mail.admin_new_inquiry.heading', [], $locale) }}

{{ __('mail.admin_new_inquiry.intro', [], $locale) }}

{{ __('mail.admin_new_inquiry.fields.reference', [], $locale) }}: {{ $inquiry->public_reference ?? ('#' . $inquiry->id) }}
{{ __('mail.admin_new_inquiry.fields.service', [], $locale) }}: {{ $serviceLabel }}
@if (! empty($inquiry->snapshot['title']))
{{ __('mail.admin_new_inquiry.fields.item', [], $locale) }}: {{ $inquiry->snapshot['title'] }}
@endif
@if (isset($inquiry->snapshot['price_vnd']) && is_numeric($inquiry->snapshot['price_vnd']))
{{ __('mail.admin_new_inquiry.fields.reference_price', [], $locale) }}: {{ number_format((int) $inquiry->snapshot['price_vnd']) }} VND
@endif
{{ __('mail.admin_new_inquiry.fields.language', [], $locale) }}: {{ strtoupper($locale) }}
{{ __('mail.admin_new_inquiry.fields.guest_name', [], $locale) }}: {{ $inquiry->name }}
@if ($inquiry->email)
{{ __('mail.admin_new_inquiry.fields.email', [], $locale) }}: {{ $inquiry->email }}
@endif
@if ($inquiry->phone)
{{ __('mail.admin_new_inquiry.fields.phone', [], $locale) }}: {{ $inquiry->phone }}
@endif
@if ($inquiry->start_date || $inquiry->end_date)
{{ __('mail.admin_new_inquiry.fields.dates', [], $locale) }}: {{ $inquiry->start_date?->toDateString() ?? '-' }}@if ($inquiry->end_date) -> {{ $inquiry->end_date->toDateString() }}@endif
@endif
@if ($inquiry->party_size)
{{ $inquiry->partySizeLabel() }}: {{ $inquiry->party_size }}
@endif
@foreach ($inquiry->serviceDetails() as $label => $value)
- {{ $label }}: {{ $value }}
@endforeach

{{ __('mail.admin_new_inquiry.fields.message', [], $locale) }}:
{{ $inquiry->message }}

@if ($guestReplyUrl)
{{ __('mail.admin_new_inquiry.reply_guest', [], $locale) }}: {{ $guestReplyUrl }}
@endif

@if ($adminUrl)
{{ __('mail.admin_new_inquiry.admin_cta', [], $locale) }}: {{ $adminUrl }}
@endif

{{ __('mail.admin_new_inquiry.footer_note', [], $locale) }}
