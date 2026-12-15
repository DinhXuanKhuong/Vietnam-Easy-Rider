<?php

namespace App\Console\Commands;

use App\Services\LaunchContentAudit;
use Illuminate\Console\Command;

class AuditLaunchContent extends Command
{
    protected $signature = 'content:audit-launch
        {--strict : Fail if any Owner sign-off target (§9.3) or SEO warning remains}
        {--json : Output the audit report as JSON}';

    protected $description = 'Audit bilingual content, fixture/placeholder leaks, media integrity, and SEO metadata for launch readiness';

    public function handle(LaunchContentAudit $audit): int
    {
        $report = $audit->run();

        if ((bool) $this->option('json')) {
            $this->line((string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return $this->exitCode($report);
        }

        $this->info('Vietnam Easy Rider — Launch Content & SEO Audit');
        $this->table(
            ['Metric', 'Count'],
            collect($report['counts'])
                ->map(fn (int $count, string $metric): array => [$metric, (string) $count])
                ->values()
                ->all(),
        );

        if ($report['blocking'] !== []) {
            $this->error('Blocking issues ('.count($report['blocking']).'):');
            foreach ($report['blocking'] as $issue) {
                $this->line('  - '.$issue);
            }
        }

        if ($report['seo_warnings'] !== []) {
            $this->warn('SEO warnings ('.count($report['seo_warnings']).'):');
            foreach ($report['seo_warnings'] as $warning) {
                $this->line('  - '.$warning);
            }
        }

        if ($report['pending_owner'] !== []) {
            $this->comment('Pending Owner sign-off (§9.3 targets — '.count($report['pending_owner']).'):');
            foreach ($report['pending_owner'] as $item) {
                $this->line('  - '.$item);
            }
        }

        $exit = $this->exitCode($report);
        if ($exit === self::SUCCESS) {
            $this->info('Audit passed.');
        }

        return $exit;
    }

    /** @param array{passed: bool, strict_passed: bool} $report */
    private function exitCode(array $report): int
    {
        if ((bool) $this->option('strict')) {
            return $report['strict_passed'] ? self::SUCCESS : self::FAILURE;
        }

        return $report['passed'] ? self::SUCCESS : self::FAILURE;
    }
}
