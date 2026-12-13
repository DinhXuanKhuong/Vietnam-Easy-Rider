<?php

return [
    'admin_recipients' => array_values(array_filter(array_map(
        static fn (string $value): string => trim($value),
        explode(',', (string) env('INQUIRY_NOTIFICATION_TO', '')),
    ))),
    'admin_from_address' => env('INQUIRY_NOTIFICATION_FROM'),
    'max_attempts' => max(1, (int) env('OUTBOX_MAX_ATTEMPTS', 4)),
    'backoff_seconds' => [60, 300, 900],
    'batch_size' => max(1, (int) env('OUTBOX_BATCH_SIZE', 25)),
    'stale_processing_seconds' => max(60, (int) env('OUTBOX_STALE_SECONDS', 300)),
    'cron_worker_max_time' => max(10, (int) env('OUTBOX_WORKER_MAX_TIME', 40)),
    'cron_worker_timeout' => max(5, (int) env('OUTBOX_WORKER_TIMEOUT', 25)),
    'cron_worker_tries' => max(1, (int) env('OUTBOX_WORKER_TRIES', 3)),
];
