<?php

namespace App\Console\Commands;

use App\Services\ProductionSecurityAudit;
use Illuminate\Console\Command;

class AuditProductionSecurity extends Command
{
    protected $signature = 'security:audit-production
        {--strict : Fail if any production environment requirement (HTTPS, APP_DEBUG=false, secure cookies, Owner MFA) is not satisfied}
        {--json : Output the audit report as JSON}';

    protected $description = 'Audit production hardening settings, public root hygiene, PII log redaction, headers, and Owner MFA readiness';

    public function handle(ProductionSecurityAudit $audit): int
    {
        $report = $audit->run();

        if ((bool) $this->option('json')) {
            $this->line((string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return $this->exitCode($report);
        }

        $this->info('Vietnam Easy Rider — Production Security Audit');

        if ($report['blocking'] !== []) {
            $this->error('Blocking issues ('.count($report['blocking']).'):');
            foreach ($report['blocking'] as $issue) {
                $this->line('  - '.$issue);
            }
        }

        if ($report['production_requirements'] !== []) {
            $this->warn('Production environment requirements ('.count($report['production_requirements']).'):');
            foreach ($report['production_requirements'] as $req) {
                $this->line('  - '.$req);
            }
        }

        if ($report['warnings'] !== []) {
            $this->comment('Recommendations ('.count($report['warnings']).'):');
            foreach ($report['warnings'] as $warning) {
                $this->line('  - '.$warning);
            }
        }

        $exit = $this->exitCode($report);
        if ($exit === self::SUCCESS) {
            $this->info('Security audit passed.');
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
