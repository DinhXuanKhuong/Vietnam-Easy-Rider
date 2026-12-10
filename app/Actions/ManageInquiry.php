<?php

namespace App\Actions;

use App\Enums\InquiryStatus;
use App\Enums\OutboxState;
use App\Models\Inquiry;
use App\Models\InquiryNote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManageInquiry
{
    public function transition(User $actor, Inquiry $inquiry, InquiryStatus $to, ?string $reason = null): Inquiry
    {
        return DB::transaction(function () use ($actor, $inquiry, $to, $reason): Inquiry {
            $locked = Inquiry::query()->lockForUpdate()->findOrFail($inquiry->id);
            Gate::forUser($actor)->authorize('transition', $locked);

            $from = $locked->status;
            if (! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot change inquiry status from {$from->value} to {$to->value}.",
                ]);
            }

            $isReopen = $from->requiresReasonTo($to);
            $cleanReason = is_string($reason) ? trim(strip_tags($reason)) : '';

            if ($isReopen) {
                Validator::make(['reason' => $cleanReason], [
                    'reason' => ['required', 'string', 'min:3', 'max:500'],
                ])->validate();
            }

            $locked->forceFill(['status' => $to])->save();

            if ($isReopen) {
                InquiryNote::query()->create([
                    'inquiry_id' => $locked->id,
                    'user_id' => $actor->id,
                    'note' => "[Reopened from {$from->value} to {$to->value}] {$cleanReason}",
                ]);
            }

            $this->audit($actor, $locked, $isReopen ? 'inquiry.reopen' : 'inquiry.transition', [
                'ref' => $locked->public_reference,
                'from' => $from->value,
                'to' => $to->value,
                'has_reason' => $isReopen,
            ]);

            return $locked;
        });
    }

    public function assign(User $actor, Inquiry $inquiry, ?int $assigneeId): Inquiry
    {
        return DB::transaction(function () use ($actor, $inquiry, $assigneeId): Inquiry {
            $locked = Inquiry::query()->lockForUpdate()->findOrFail($inquiry->id);
            Gate::forUser($actor)->authorize('assign', $locked);

            if ($assigneeId !== null) {
                $target = User::query()->find($assigneeId);
                if (! $target || ! $target->isOwner()) {
                    throw ValidationException::withMessages([
                        'assigned_to' => 'Inquiries can only be assigned to an active owner account.',
                    ]);
                }
            }

            $before = $locked->assigned_to;
            $locked->forceFill(['assigned_to' => $assigneeId])->save();

            $this->audit($actor, $locked, 'inquiry.assign', [
                'ref' => $locked->public_reference,
                'from_user_id' => $before,
                'to_user_id' => $assigneeId,
            ]);

            return $locked;
        });
    }

    public function addNote(User $actor, Inquiry $inquiry, string $note): InquiryNote
    {
        return DB::transaction(function () use ($actor, $inquiry, $note): InquiryNote {
            $locked = Inquiry::query()->lockForUpdate()->findOrFail($inquiry->id);
            Gate::forUser($actor)->authorize('addNote', $locked);

            $clean = trim(strip_tags($note));
            Validator::make(['note' => $clean], [
                'note' => ['required', 'string', 'max:2000'],
            ])->validate();

            $created = InquiryNote::query()->create([
                'inquiry_id' => $locked->id,
                'user_id' => $actor->id,
                'note' => $clean,
            ]);

            $this->audit($actor, $locked, 'inquiry.note_added', [
                'ref' => $locked->public_reference,
                'note_id' => $created->id,
            ]);

            return $created;
        });
    }

    public function retryFailedNotifications(User $actor, Inquiry $inquiry): int
    {
        return DB::transaction(function () use ($actor, $inquiry): int {
            $locked = Inquiry::query()->lockForUpdate()->findOrFail($inquiry->id);
            Gate::forUser($actor)->authorize('update', $locked);

            $count = $locked->outboxEntries()
                ->where('state', OutboxState::Failed->value)
                ->update([
                    'state' => OutboxState::Pending->value,
                    'attempts' => 0,
                    'next_attempt_at' => now(),
                    'last_error_code' => null,
                    'updated_at' => now(),
                ]);

            if ($count > 0) {
                $this->audit($actor, $locked, 'inquiry.outbox_retry', [
                    'ref' => $locked->public_reference,
                    'count' => $count,
                ]);
            }

            return $count;
        });
    }

    private function audit(User $actor, Inquiry $inquiry, string $action, array $safeChanges): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $actor->id,
            'action' => $action,
            'entity_type' => $inquiry->getMorphClass(),
            'entity_id' => $inquiry->id,
            'safe_changes' => json_encode($safeChanges, JSON_THROW_ON_ERROR),
        ]);
    }
}
