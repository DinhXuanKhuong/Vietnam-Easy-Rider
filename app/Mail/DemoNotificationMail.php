<?php

namespace App\Mail;

use App\Enums\Locale;
use App\Support\NotificationRecipients;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class DemoNotificationMail extends Mailable
{
    public function __construct(
        public readonly Locale $mailLocale,
        public readonly string $environment,
    ) {}

    public function envelope(): Envelope
    {
        $locale = $this->mailLocale->value;
        $envLabel = strtoupper($this->environment);
        $fromAddress = (string) config('mail.from.address');
        $fromName = NotificationRecipients::sanitizeHeaderName((string) config('mail.from.name')) ?? config('app.name', 'Vietnam Easy Rider');

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            subject: __('mail.demo.subject', ['env' => $envLabel], $locale),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.demo',
            text: 'mail.demo-text',
            with: [
                'locale' => $this->mailLocale->value,
                'envLabel' => strtoupper($this->environment),
                'mailer' => (string) config('mail.default'),
                'fromAddress' => (string) config('mail.from.address'),
                'sentAt' => now()->toIso8601String(),
            ],
        );
    }
}
