<?php

namespace App\Services;

use App\Enums\OutboxKind;
use App\Enums\OutboxState;
use App\Exceptions\OutboxDeliveryException;
use App\Mail\AdminNewInquiryMail;
use App\Mail\GuestInquiryAcknowledgementMail;
use App\Models\NotificationOutbox;
use App\Support\MailErrorClassifier;
use App\Support\NotificationRecipients;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationDeliveryService
{
    public function __construct(private readonly NotificationRecipients $recipients) {}

    public function deliver(int $outboxId): OutboxState
    {
        $maxAttempts = max(1, (int) config('notifications.max_attempts', 4));

        /** @var array{status: OutboxState, entry: ?NotificationOutbox, attempt: int} $claim */
        $claim = DB::transaction(function () use ($outboxId, $maxAttempts): array {
            $entry = NotificationOutbox::query()
                ->with('inquiry')
                ->lockForUpdate()
                ->find($outboxId);

            if (! $entry || ! $entry->inquiry) {
                return ['status' => OutboxState::Failed, 'entry' => null, 'attempt' => 0];
            }

            if ($entry->state === OutboxState::Sent) {
                return ['status' => OutboxState::Sent, 'entry' => null, 'attempt' => $entry->attempts];
            }

            if ($entry->state === OutboxState::Failed) {
                return ['status' => OutboxState::Failed, 'entry' => null, 'attempt' => $entry->attempts];
            }

            if ($entry->state === OutboxState::Pending && $entry->next_attempt_at !== null && $entry->next_attempt_at->isFuture()) {
                return ['status' => OutboxState::Pending, 'entry' => null, 'attempt' => $entry->attempts];
            }

            if ($entry->attempts >= $maxAttempts) {
                $entry->forceFill([
                    'state' => OutboxState::Failed,
                    'next_attempt_at' => null,
                    'last_error_code' => $entry->last_error_code ?: 'MAX_ATTEMPTS_EXCEEDED',
                ])->save();

                return ['status' => OutboxState::Failed, 'entry' => null, 'attempt' => $entry->attempts];
            }

            $attemptNumber = $entry->attempts + 1;
            $entry->forceFill([
                'state' => OutboxState::Processing,
                'attempts' => $attemptNumber,
            ])->save();

            return ['status' => OutboxState::Processing, 'entry' => $entry, 'attempt' => $attemptNumber];
        });

        $entry = $claim['entry'];
        if ($entry === null) {
            return $claim['status'];
        }

        $inquiry = $entry->inquiry;
        $attemptNumber = $claim['attempt'];

        try {
            $fromAddress = NotificationRecipients::sanitizeEmail(
                is_string(config('mail.from.address')) ? config('mail.from.address') : null,
            );
            if ($fromAddress === null) {
                throw new OutboxDeliveryException('INVALID_FROM_ADDRESS');
            }

            if ($entry->kind === OutboxKind::AdminNewInquiry) {
                $to = $this->recipients->adminRecipients();
                if ($to === []) {
                    throw new OutboxDeliveryException('NO_ADMIN_RECIPIENT');
                }

                $adminUrl = rtrim((string) config('app.url'), '/').'/admin/inquiries/'.$inquiry->id;
                Mail::to($to)->send(new AdminNewInquiryMail($inquiry, $adminUrl));
            } elseif ($entry->kind === OutboxKind::GuestAcknowledgement) {
                $guestEmail = NotificationRecipients::sanitizeEmail($inquiry->email);
                if ($guestEmail === null) {
                    throw new OutboxDeliveryException('MISSING_GUEST_EMAIL');
                }

                Mail::to($guestEmail)->send(
                    new GuestInquiryAcknowledgementMail($inquiry, $this->recipients->siteReplyTo()),
                );
            }

            $entry->forceFill([
                'state' => OutboxState::Sent,
                'sent_at' => now(),
                'next_attempt_at' => null,
                'last_error_code' => null,
            ])->save();

            return OutboxState::Sent;
        } catch (Throwable $error) {
            $code = MailErrorClassifier::classify($error);
            $isPermanent = in_array($code, ['MISSING_GUEST_EMAIL', 'INVALID_FROM_ADDRESS'], true);
            $isExhausted = $isPermanent || $attemptNumber >= $maxAttempts;

            if ($isExhausted) {
                $entry->forceFill([
                    'state' => OutboxState::Failed,
                    'next_attempt_at' => null,
                    'last_error_code' => $code,
                ])->save();
            } else {
                $delay = $this->backoffSecondsForAttempt($attemptNumber);
                $entry->forceFill([
                    'state' => OutboxState::Pending,
                    'next_attempt_at' => now()->addSeconds($delay),
                    'last_error_code' => $code,
                ])->save();
            }

            Log::warning('Inquiry notification delivery failed.', [
                'outbox_id' => $entry->id,
                'inquiry_ref' => $inquiry->public_reference,
                'kind' => $entry->kind->value,
                'attempt' => $attemptNumber,
                'max_attempts' => $maxAttempts,
                'state' => $entry->state->value,
                'error_code' => $code,
            ]);

            return $entry->state;
        }
    }

    private function backoffSecondsForAttempt(int $attemptNumber): int
    {
        $schedule = config('notifications.backoff_seconds', [60, 300, 900]);
        if (! is_array($schedule) || $schedule === []) {
            return 60;
        }

        $values = array_values(array_map(static fn (mixed $v): int => max(1, (int) $v), $schedule));
        $index = min(max(0, $attemptNumber - 1), count($values) - 1);

        return $values[$index];
    }
}
