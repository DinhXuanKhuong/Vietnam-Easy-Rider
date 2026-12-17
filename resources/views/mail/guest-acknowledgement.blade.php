<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('mail.guest_acknowledgement.summary_heading', [], $locale) }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1c1917; line-height: 1.5;">
    <p>{{ __('mail.guest_acknowledgement.greeting', ['name' => $inquiry->name], $locale) }}</p>
    <p>{{ __('mail.guest_acknowledgement.received_line', [], $locale) }}</p>
    <p style="background: #fef3c7; padding: 10px 12px; border-radius: 6px;">
        <strong>{{ __('mail.guest_acknowledgement.not_confirmed_notice', [], $locale) }}</strong>
    </p>

    <h2 style="font-size: 16px; margin-top: 16px;">{{ __('mail.guest_acknowledgement.summary_heading', [], $locale) }}</h2>
    <table cellpadding="6" cellspacing="0" border="0" style="border-collapse: collapse; width: 100%; max-width: 600px;">
        <tr>
            <td><strong>{{ __('mail.guest_acknowledgement.fields.reference', [], $locale) }}</strong></td>
            <td>{{ $inquiry->public_reference ?? ('#' . $inquiry->id) }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('mail.guest_acknowledgement.fields.service', [], $locale) }}</strong></td>
            <td>{{ $serviceLabel }}</td>
        </tr>
        @if (! empty($inquiry->snapshot['title']))
            <tr>
                <td><strong>{{ __('mail.guest_acknowledgement.fields.item', [], $locale) }}</strong></td>
                <td>{{ $inquiry->snapshot['title'] }}</td>
            </tr>
        @endif
        @if ($inquiry->start_date || $inquiry->end_date)
            <tr>
                <td><strong>{{ __('mail.guest_acknowledgement.fields.dates', [], $locale) }}</strong></td>
                <td>{{ $inquiry->start_date?->toDateString() ?? '—' }}@if ($inquiry->end_date) → {{ $inquiry->end_date->toDateString() }}@endif</td>
            </tr>
        @endif
        @if ($inquiry->party_size)
            <tr>
                <td><strong>{{ $inquiry->partySizeLabel() }}</strong></td>
                <td>{{ $inquiry->party_size }}</td>
            </tr>
        @endif
        @foreach ($inquiry->serviceDetails() as $label => $value)
            <tr>
                <td><strong>{{ $label }}</strong></td>
                <td>{{ $value }}</td>
            </tr>
        @endforeach
    </table>

    <p style="margin-top: 16px;">{{ __('mail.guest_acknowledgement.next_steps', [], $locale) }}</p>
    <p>{{ __('mail.guest_acknowledgement.signoff', [], $locale) }}</p>
</body>
</html>
