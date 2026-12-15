{{ __('mail.demo.heading', [], $locale) }}

{{ __('mail.demo.body', ['env' => $envLabel], $locale) }}

Environment: {{ $envLabel }}
Mailer: {{ $mailer }}
From: {{ $fromAddress }}
Timestamp: {{ $sentAt }}
