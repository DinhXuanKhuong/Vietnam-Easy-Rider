<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationsSmokeAndBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_ops_smoke_check_passes_and_outputs_valid_json(): void
    {
        Storage::fake('media');

        $this->artisan('ops:smoke-check')
            ->expectsOutputToContain('Smoke check passed.')
            ->assertExitCode(0);

        $this->artisan('ops:smoke-check', ['--json' => true])
            ->expectsOutputToContain('"passed": true')
            ->assertExitCode(0);
    }

    public function test_all_ops_shell_scripts_pass_bash_syntax_check(): void
    {
        $scripts = [
            base_path('scripts/ops/build-release.sh'),
            base_path('scripts/ops/deploy-release.sh'),
            base_path('scripts/ops/rollback-release.sh'),
            base_path('scripts/ops/backup-offhost.sh'),
            base_path('scripts/ops/restore-backup.sh'),
        ];

        foreach ($scripts as $script) {
            $this->assertFileExists($script);

            $output = [];
            $exitCode = 0;
            exec('bash -n '.escapeshellarg($script).' 2>&1', $output, $exitCode);

            $this->assertSame(0, $exitCode, "Syntax error in {$script}: ".implode("\n", $output));

            // Ensure CloudLinux/CageFS compatibility (no /dev/fd process substitution)
            $contents = (string) file_get_contents($script);
            $this->assertStringNotContainsString('< <(', $contents, "{$script} must avoid process substitution for CageFS compatibility.");
        }

        // Ensure build-release.sh anchors root excludes so vendor/**/dist (Livewire/Filament) is preserved
        $buildScript = (string) file_get_contents(base_path('scripts/ops/build-release.sh'));
        $this->assertStringContainsString("--exclude='./dist'", $buildScript);
        $this->assertStringNotContainsString("--exclude='dist'", $buildScript);
    }

    public function test_encrypted_backup_and_restore_drill_recovers_database_and_media_files(): void
    {
        $work = sys_get_temp_dir().'/ver_backup_drill_'.Str::random(8);
        $appRoot = $work.'/app';
        $backupDir = $work.'/backups';
        $keyFile = $work.'/backup.key';

        mkdir($appRoot.'/database', 0755, true);
        mkdir($appRoot.'/storage/app/private/media/sample-uuid', 0755, true);
        mkdir($backupDir, 0755, true);

        try {
            file_put_contents($keyFile, 'drill-passphrase-'.Str::random(24));
            chmod($keyFile, 0600);

            $sqlitePath = $appRoot.'/database/database.sqlite';
            file_put_contents($sqlitePath, 'SQLITE-DRILL-SNAPSHOT-CONTENT');

            $mediaFile = $appRoot.'/storage/app/private/media/sample-uuid/480.webp';
            file_put_contents($mediaFile, 'WEBP-MEDIA-BYTES-12345');

            file_put_contents($appRoot.'/.env', "APP_ENV=staging\nDB_CONNECTION=sqlite\nDB_DATABASE={$sqlitePath}\n");

            $backupScript = base_path('scripts/ops/backup-offhost.sh');
            $restoreScript = base_path('scripts/ops/restore-backup.sh');

            $backupCmd = sprintf(
                'BACKUP_ENCRYPTION_KEY_FILE=%s bash %s %s %s 2>&1',
                escapeshellarg($keyFile),
                escapeshellarg($backupScript),
                escapeshellarg($appRoot),
                escapeshellarg($backupDir),
            );
            $backupOut = [];
            $backupExit = 0;
            exec($backupCmd, $backupOut, $backupExit);
            $this->assertSame(0, $backupExit, implode("\n", $backupOut));

            $archives = glob($backupDir.'/ver-backup-*.tar.gz.enc');
            $this->assertNotFalse($archives);
            $this->assertCount(1, $archives);
            $archivePath = $archives[0];
            $this->assertFileExists($archivePath.'.sha256');

            // Verify archive is encrypted (plaintext marker must not appear in ciphertext)
            $cipherBytes = (string) file_get_contents($archivePath);
            $this->assertStringNotContainsString('SQLITE-DRILL-SNAPSHOT-CONTENT', $cipherBytes);
            $this->assertStringNotContainsString('WEBP-MEDIA-BYTES-12345', $cipherBytes);

            // Simulate total loss of DB and media
            unlink($sqlitePath);
            unlink($mediaFile);
            $this->assertFileDoesNotExist($sqlitePath);
            $this->assertFileDoesNotExist($mediaFile);

            // Run restore script (skip artisan in isolated temp dir without vendor/)
            $restoreCmd = sprintf(
                'SKIP_ARTISAN=1 BACKUP_ENCRYPTION_KEY_FILE=%s bash %s %s %s 2>&1',
                escapeshellarg($keyFile),
                escapeshellarg($restoreScript),
                escapeshellarg($archivePath),
                escapeshellarg($appRoot),
            );
            $restoreOut = [];
            $restoreExit = 0;
            exec($restoreCmd, $restoreOut, $restoreExit);
            $this->assertSame(0, $restoreExit, implode("\n", $restoreOut));

            // Confirm DB and media restored bit-for-bit
            $this->assertFileExists($sqlitePath);
            $this->assertSame('SQLITE-DRILL-SNAPSHOT-CONTENT', file_get_contents($sqlitePath));
            $this->assertFileExists($mediaFile);
            $this->assertSame('WEBP-MEDIA-BYTES-12345', file_get_contents($mediaFile));
        } finally {
            exec('rm -rf '.escapeshellarg($work));
        }
    }
}
