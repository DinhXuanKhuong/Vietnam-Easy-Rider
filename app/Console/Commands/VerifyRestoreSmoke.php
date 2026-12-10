<?php

namespace App\Console\Commands;

use App\Models\Inquiry;
use App\Models\Media;
use App\Models\Page;
use App\Models\Rental;
use App\Models\Tour;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class VerifyRestoreSmoke extends Command
{
    protected $signature = 'ops:smoke-check
        {--json : Output smoke check results as JSON}';

    protected $description = 'Run post-deploy, post-rollback, or post-restore health and data integrity smoke checks';

    public function handle(Migrator $migrator): int
    {
        $checks = [];
        $failed = [];

        // 1. Database connectivity
        try {
            DB::connection()->getPdo();
            $checks['database'] = 'ok';
        } catch (Throwable $e) {
            $checks['database'] = 'failed';
            $failed[] = 'Database connection failed: '.$e->getMessage();
        }

        // 2. Pending migrations check
        try {
            $ran = $migrator->getRepository()->repositoryExists()
                ? $migrator->getRepository()->getRan()
                : [];
            $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
            $pending = array_values(array_diff($files, $ran));
            $checks['pending_migrations'] = count($pending);
            if ($pending !== []) {
                $failed[] = 'Pending migrations detected: '.implode(', ', $pending);
            }
        } catch (Throwable $e) {
            $checks['pending_migrations'] = -1;
            $failed[] = 'Unable to inspect migrations: '.$e->getMessage();
        }

        // 3. Cache read/write check
        try {
            $probeKey = 'ops.smoke.probe';
            Cache::put($probeKey, 'ok', 10);
            $val = Cache::get($probeKey);
            Cache::forget($probeKey);
            $checks['cache'] = $val === 'ok' ? 'ok' : 'failed';
            if ($val !== 'ok') {
                $failed[] = 'Cache store failed read/write probe.';
            }
        } catch (Throwable $e) {
            $checks['cache'] = 'failed';
            $failed[] = 'Cache store exception: '.$e->getMessage();
        }

        // 4. Media disk readability
        try {
            Storage::disk('media')->files();
            $checks['media_disk'] = 'ok';
        } catch (Throwable $e) {
            $checks['media_disk'] = 'failed';
            $failed[] = 'Media disk unreadable: '.$e->getMessage();
        }

        // 5. Core table counts
        $counts = [];
        if ($failed === []) {
            $counts = [
                'pages' => Page::query()->count(),
                'tours' => Tour::query()->count(),
                'rentals' => Rental::query()->count(),
                'media' => Media::query()->count(),
                'inquiries' => Inquiry::query()->count(),
            ];
        }

        $payload = [
            'passed' => $failed === [],
            'checks' => $checks,
            'counts' => $counts,
            'errors' => $failed,
        ];

        if ((bool) $this->option('json')) {
            $this->line((string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return $failed === [] ? self::SUCCESS : self::FAILURE;
        }

        $this->info('Vietnam Easy Rider — Operations Smoke Check');
        $this->table(
            ['Check', 'Status'],
            collect($checks)->map(fn (mixed $v, string $k): array => [$k, (string) $v])->values()->all(),
        );

        if ($counts !== []) {
            $this->table(
                ['Table', 'Rows'],
                collect($counts)->map(fn (int $v, string $k): array => [$k, (string) $v])->values()->all(),
            );
        }

        if ($failed !== []) {
            foreach ($failed as $err) {
                $this->error('  - '.$err);
            }

            return self::FAILURE;
        }

        $this->info('Smoke check passed.');

        return self::SUCCESS;
    }
}
