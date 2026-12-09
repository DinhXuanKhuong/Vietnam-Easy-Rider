<?php

namespace App\Jobs;

use App\Services\NotificationDeliveryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendInquiryNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public readonly int $outboxId)
    {
        $this->timeout = max(5, (int) config('notifications.cron_worker_timeout', 25));
    }

    public function handle(NotificationDeliveryService $delivery): void
    {
        $delivery->deliver($this->outboxId);
    }
}
