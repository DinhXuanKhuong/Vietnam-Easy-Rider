<?php

namespace App\Console\Commands;

use App\Enums\InquiryStatus;
use App\Enums\OutboxState;
use App\Models\Inquiry;
use App\Models\NotificationOutbox;
use Illuminate\Console\Command;

class PruneRetentionData extends Command
{
    protected $signature = 'data:prune-retention
        {--dry-run : Report eligible records without deleting or anonymizing them}';

    protected $description = 'Prune expired notification outbox records and anonymize PII on aged terminal inquiries per retention policy';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $sentCutoff = now()->subDays((int) config('security.retention.outbox_sent_days', 30));
        $failedCutoff = now()->subDays((int) config('security.retention.outbox_failed_days', 90));
        $inquiryCutoff = now()->subDays((int) config('security.retention.inquiry_anonymize_days', 365));

        $sentQuery = NotificationOutbox::query()
            ->where('state', OutboxState::Sent->value)
            ->where('updated_at', '<', $sentCutoff);

        $failedQuery = NotificationOutbox::query()
            ->where('state', OutboxState::Failed->value)
            ->where('updated_at', '<', $failedCutoff);

        $terminalStatuses = [
            InquiryStatus::Confirmed->value,
            InquiryStatus::Declined->value,
            InquiryStatus::Cancelled->value,
        ];

        $inquiryQuery = Inquiry::query()
            ->whereIn('status', $terminalStatuses)
            ->where('updated_at', '<', $inquiryCutoff)
            ->where('name', '!=', '[anonymized]');

        $sentCount = (clone $sentQuery)->count();
        $failedCount = (clone $failedQuery)->count();
        $inquiryCount = (clone $inquiryQuery)->count();

        if (! $dryRun) {
            if ($sentCount > 0) {
                $sentQuery->delete();
            }
            if ($failedCount > 0) {
                $failedQuery->delete();
            }
            if ($inquiryCount > 0) {
                $inquiryQuery->update([
                    'name' => '[anonymized]',
                    'email' => 'anonymized@redacted.invalid',
                    'phone' => null,
                    'message' => '[anonymized]',
                    'snapshot->details' => null,
                ]);
            }
        }

        $prefix = $dryRun ? '[DRY RUN] Would process' : 'Processed';
        $this->info("{$prefix}: {$sentCount} sent outbox, {$failedCount} failed outbox, {$inquiryCount} aged terminal inquiry record(s).");

        return self::SUCCESS;
    }
}
