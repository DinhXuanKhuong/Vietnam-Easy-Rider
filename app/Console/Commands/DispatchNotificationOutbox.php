<?php

namespace App\Console\Commands;

use App\Services\OutboxDispatcher;
use Illuminate\Console\Command;

class DispatchNotificationOutbox extends Command
{
    protected $signature = 'notifications:dispatch-outbox {--limit= : Maximum due outbox rows to claim per run}';

    protected $description = 'Claim due notification outbox rows and dispatch queued delivery jobs';

    public function handle(OutboxDispatcher $dispatcher): int
    {
        $rawLimit = $this->option('limit');
        $limit = is_numeric($rawLimit) ? max(1, (int) $rawLimit) : null;

        $result = $dispatcher->dispatchDue($limit);

        $this->info(sprintf(
            'Recovered %d stale row(s); dispatched %d outbox notification(s).',
            $result['recovered'],
            $result['dispatched'],
        ));

        return self::SUCCESS;
    }
}
