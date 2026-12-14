<?php

namespace App\Mail;

use App\Models\Inquiry;
use App\Support\NotificationRecipients;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminNewInquiryMail extends Mailable
{
    public function __construct(
        public readonly Inquiry $inquiry,
        public readonly ?string $adminUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        $locale = $this->inquiry->locale->value;
        $serviceLabel = __('inquiry.services.'.$this->inquiry->service->value, [], $locale);
        $adminFrom = config('notifications.admin_from_address');
        $fromAddress = NotificationRecipients::sanitizeEmail(is_string($adminFrom) ? $adminFrom : null)
            ?? (string) config('mail.from.address');
        $fromName = NotificationRecipients::sanitizeHeaderName((string) config('mail.from.name')) ?? config('app.name', 'Vietnam Easy Rider');

        $businessAddress = NotificationRecipients::sanitizeEmail(config('mail.from.address'));
        $replyTo = $businessAddress !== null && strrchr($businessAddress, '@') === strrchr($fromAddress, '@')
            ? [new Address($businessAddress, $fromName)]
            : [];

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: $replyTo,
            subject: __('mail.admin_new_inquiry.subject', [
                'reference' => $this->inquiry->public_reference ?? ('#'.$this->inquiry->id),
                'service' => $serviceLabel,
            ], $locale),
        );
    }

    public function content(): Content
    {
        $locale = $this->inquiry->locale->value;
        $guestEmail = NotificationRecipients::sanitizeEmail($this->inquiry->email);
        $at = $guestEmail === null ? false : strrpos($guestEmail, '@');
        $guestReplyUrl = $at === false ? null : 'mailto:'.rawurlencode(substr($guestEmail, 0, $at)).substr($guestEmail, $at);

        return new Content(
            view: 'mail.admin-new-inquiry',
            text: 'mail.admin-new-inquiry-text',
            with: [
                'locale' => $locale,
                'inquiry' => $this->inquiry,
                'serviceLabel' => __('inquiry.services.'.$this->inquiry->service->value, [], $locale),
                'adminUrl' => $this->adminUrl,
                'guestReplyUrl' => $guestReplyUrl,
            ],
        );
    }
}
