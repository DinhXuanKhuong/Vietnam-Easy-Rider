<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('mail.demo.heading', [], $locale) }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1c1917; line-height: 1.5;">
    <h1 style="font-size: 20px; margin-bottom: 8px;">{{ __('mail.demo.heading', [], $locale) }}</h1>
    <p>{{ __('mail.demo.body', ['env' => $envLabel], $locale) }}</p>
    <ul>
        <li>Environment: {{ $envLabel }}</li>
        <li>Mailer: {{ $mailer }}</li>
        <li>From: {{ $fromAddress }}</li>
        <li>Timestamp: {{ $sentAt }}</li>
    </ul>
</body>
</html>
