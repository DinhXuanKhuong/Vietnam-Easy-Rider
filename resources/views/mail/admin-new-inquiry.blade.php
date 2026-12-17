<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('mail.admin_new_inquiry.heading', [], $locale) }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1c1917; line-height: 1.5;">
    <h1 style="font-size: 20px; margin-bottom: 8px;">{{ __('mail.admin_new_inquiry.heading', [], $locale) }}</h1>
    <p style="margin-top: 0;">{{ __('mail.admin_new_inquiry.intro', [], $locale) }}</p>

    <table cellpadding="6" cellspacing="0" border="0" style="border-collapse: collapse; width: 100%; max-width: 640px;">
        <tr>
            <td><strong>{{ __('mail.admin_new_inquiry.fields.reference', [], $locale) }}</strong></td>
            <td>{{ $inquiry->public_reference ?? ('#' . $inquiry->id) }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('mail.admin_new_inquiry.fields.service', [], $locale) }}</strong></td>
            <td>{{ $serviceLabel }}</td>
        </tr>
        @if (! empty($inquiry->snapshot['title']))
            <tr>
                <td><strong>{{ __('mail.admin_new_inquiry.fields.item', [], $locale) }}</strong></td>
                <td>{{ $inquiry->snapshot['title'] }}</td>
            </tr>
        @endif
        @if (isset($inquiry->snapshot['price_vnd']) && is_numeric($inquiry->snapshot['price_vnd']))
            <tr>
                <td><strong>{{ __('mail.admin_new_inquiry.fields.reference_price', [], $locale) }}</strong></td>
                <td>{{ number_format((int) $inquiry->snapshot['price_vnd']) }} VND</td>
            </tr>
        @endif
        <tr>
            <td><strong>{{ __('mail.admin_new_inquiry.fields.language', [], $locale) }}</strong></td>
            <td>{{ strtoupper($locale) }}</td>
        </tr>
        <tr>
            <td><strong>{{ __('mail.admin_new_inquiry.fields.guest_name', [], $locale) }}</strong></td>
            <td>{{ $inquiry->name }}</td>
        </tr>
        @if ($inquiry->email)
            <tr>
                <td><strong>{{ __('mail.admin_new_inquiry.fields.email', [], $locale) }}</strong></td>
                <td>{{ $inquiry->email }}</td>
            </tr>
        @endif
        @if ($inquiry->phone)
            <tr>
                <td><strong>{{ __('mail.admin_new_inquiry.fields.phone', [], $locale) }}</strong></td>
                <td>{{ $inquiry->phone }}</td>
            </tr>
        @endif
        @if ($inquiry->start_date || $inquiry->end_date)
            <tr>
                <td><strong>{{ __('mail.admin_new_inquiry.fields.dates', [], $locale) }}</strong></td>
                <td>{{ $inquiry->start_date?->toDateString() ?? '—' }}@if ($inquiry->end_date) → {{ $inquiry->end_date->toDateString() }}@endif</td>
            </tr>
        @endif
        @if ($inquiry->party_size)
            <tr>
                <td><strong>{{ $inquiry->partySizeLabel() }}</strong></td>
                <td>{{ $inquiry->party_size }}</td>
            </tr>
        @endif
        <tr>
            <td><strong>{{ __('mail.admin_new_inquiry.fields.submitted_at', [], $locale) }}</strong></td>
            <td>{{ $inquiry->created_at?->toIso8601String() ?? '' }}</td>
        </tr>
        @foreach ($inquiry->serviceDetails() as $label => $value)
            <tr>
                <td><strong>{{ $label }}</strong></td>
                <td>{{ $value }}</td>
            </tr>
        @endforeach
    </table>

    <h2 style="font-size: 16px; margin-top: 16px; margin-bottom: 6px;">{{ __('mail.admin_new_inquiry.fields.message', [], $locale) }}</h2>
    <p style="white-space: pre-line; background: #f5f5f4; padding: 12px; border-radius: 6px;">{{ $inquiry->message }}</p>

    @if ($guestReplyUrl)
        <p><a href="{{ $guestReplyUrl }}">{{ __('mail.admin_new_inquiry.reply_guest', [], $locale) }}</a></p>
    @endif

    @if ($adminUrl)
        <p style="margin-top: 16px;">
            <a href="{{ $adminUrl }}" style="display: inline-block; padding: 10px 16px; background: #1c1917; color: #ffffff; text-decoration: none; border-radius: 6px;">
                {{ __('mail.admin_new_inquiry.admin_cta', [], $locale) }}
            </a>
        </p>
    @endif

    <p style="font-size: 13px; color: #57534e; margin-top: 20px;">{{ __('mail.admin_new_inquiry.footer_note', [], $locale) }}</p>
</body>
</html>
