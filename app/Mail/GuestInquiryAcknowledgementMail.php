<?php

namespace App\Mail;

use App\Models\Inquiry;
use App\Support\NotificationRecipients;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class GuestInquiryAcknowledgementMail extends Mailable
{
    public function __construct(
        public readonly Inquiry $inquiry,
        public readonly ?string $replyToEmail = null,
    ) {}

    public function envelope(): Envelope
    {
        $locale = $this->inquiry->locale->value;
        $fromAddress = (string) config('mail.from.address');
        $fromName = NotificationRecipients::sanitizeHeaderName((string) config('mail.from.name')) ?? config('app.name', 'Vietnam Easy Rider');

        $replyTo = [];
        $cleanReplyTo = NotificationRecipients::sanitizeEmail($this->replyToEmail);
        if ($cleanReplyTo !== null) {
            $replyTo[] = new Address($cleanReplyTo, $fromName);
        }

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: $replyTo,
            subject: __('mail.guest_acknowledgement.subject', [
                'reference' => $this->inquiry->public_reference ?? ('#'.$this->inquiry->id),
            ], $locale),
        );
    }

    public function content(): Content
    {
        $locale = $this->inquiry->locale->value;

        return new Content(
            view: 'mail.guest-acknowledgement',
            text: 'mail.guest-acknowledgement-text',
            with: [
                'locale' => $locale,
                'inquiry' => $this->inquiry,
                'serviceLabel' => __('inquiry.services.'.$this->inquiry->service->value, [], $locale),
            ],
        );
    }
}
