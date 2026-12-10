<?php

namespace App\Services;

use App\Enums\OutboxState;
use App\Jobs\SendInquiryNotificationJob;
use App\Models\NotificationOutbox;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OutboxDispatcher
{
    /** @return array{recovered: int, dispatched: int} */
    public function dispatchDue(?int $limit = null): array
    {
        $lock = Cache::lock('notifications:outbox-dispatcher', 55);
        if (! $lock->get()) {
            return ['recovered' => 0, 'dispatched' => 0];
        }

        try {
            $recovered = $this->recoverStaleProcessing();
            $batchSize = max(1, $limit ?? (int) config('notifications.batch_size', 25));

            /** @var list<int> $claimedIds */
            $claimedIds = DB::transaction(function () use ($batchSize): array {
                $now = now();
                $rows = NotificationOutbox::query()
                    ->where('state', OutboxState::Pending->value)
                    ->where(function ($query) use ($now): void {
                        $query->whereNull('next_attempt_at')
                            ->orWhere('next_attempt_at', '<=', $now);
                    })
                    ->orderBy('next_attempt_at')
                    ->orderBy('id')
                    ->limit($batchSize)
                    ->lockForUpdate()
                    ->get();

                $ids = [];
                foreach ($rows as $row) {
                    $row->forceFill(['state' => OutboxState::Processing])->save();
                    $ids[] = $row->id;
                }

                return $ids;
            });

            foreach ($claimedIds as $id) {
                SendInquiryNotificationJob::dispatch($id);
            }

            return [
                'recovered' => $recovered,
                'dispatched' => count($claimedIds),
            ];
        } finally {
            $lock->release();
        }
    }

    private function recoverStaleProcessing(): int
    {
        $staleSeconds = max(60, (int) config('notifications.stale_processing_seconds', 300));
        $maxAttempts = max(1, (int) config('notifications.max_attempts', 4));

        return DB::transaction(function () use ($staleSeconds, $maxAttempts): int {
            $cutoff = now()->subSeconds($staleSeconds);
            $staleRows = NotificationOutbox::query()
                ->where('state', OutboxState::Processing->value)
                ->where('updated_at', '<=', $cutoff)
                ->lockForUpdate()
                ->get();

            foreach ($staleRows as $row) {
                if ($row->attempts >= $maxAttempts) {
                    $row->forceFill([
                        'state' => OutboxState::Failed,
                        'next_attempt_at' => null,
                        'last_error_code' => $row->last_error_code ?: 'WORKER_TIMEOUT_EXHAUSTED',
                    ])->save();
                } else {
                    $row->forceFill([
                        'state' => OutboxState::Pending,
                        'next_attempt_at' => now(),
                        'last_error_code' => 'WORKER_TIMEOUT_RECOVERED',
                    ])->save();
                }
            }

            return $staleRows->count();
        });
    }
}
