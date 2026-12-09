<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class HandoverDocumentationTest extends TestCase
{
    public function test_handover_and_runbook_documents_exist_and_reference_valid_artisan_commands(): void
    {
        $docs = [
            base_path('docs/ADMIN_GUIDE_VI.md'),
            base_path('docs/MAINTENANCE_AND_HANDOVER.md'),
            base_path('docs/P6_GO_LIVE_UAT_CHECKLIST.md'),
            base_path('docs/P6_PRODUCTION_SECURITY_PLAN.md'),
            base_path('docs/P6_STAGING_BACKUP_ROLLBACK_RUNBOOK.md'),
        ];

        $registeredCommands = array_keys(Artisan::all());

        foreach ($docs as $path) {
            $this->assertFileExists($path);
            $content = (string) file_get_contents($path);
            $this->assertNotEmpty(trim($content));

            // Verify every documented `php artisan <namespace:command>` is actually registered
            preg_match_all('/php artisan ([a-z]+:[a-z0-9\-]+)/', $content, $matches);
            foreach (array_unique($matches[1]) as $command) {
                $this->assertContains(
                    $command,
                    $registeredCommands,
                    "Document {$path} references unregistered Artisan command '{$command}'.",
                );
            }
        }
    }
}
