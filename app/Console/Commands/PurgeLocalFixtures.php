<?php

namespace App\Console\Commands;

use App\Models\Review;
use App\Models\SiteSetting;
use App\Support\PublicCache;
use Illuminate\Console\Command;

class PurgeLocalFixtures extends Command
{
    protected $signature = 'content:purge-fixtures
        {--dry-run : Preview fixture records and placeholder values without modifying the database}';

    protected $description = 'Safely remove LocalFixtureSeeder placeholder records and .test values without touching approved content';

    public function handle(PublicCache $cache): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $removedReviews = 0;
        $cleanedSettings = [];

        $fixtureReviews = Review::query()
            ->where('display_name', 'like', '%(Fixture)%')
            ->orWhere('consent_reference', 'like', 'Fixture consent%')
            ->get();

        foreach ($fixtureReviews as $review) {
            $removedReviews++;
            if (! $dryRun) {
                $review->delete();
            }
        }

        $contact = SiteSetting::query()->where('key', 'contact')->first();
        if ($contact && is_array($contact->value)) {
            $email = strtolower(trim((string) ($contact->value['email'] ?? '')));
            if ($email !== '' && (str_ends_with($email, '.test') || str_ends_with($email, '@example.com'))) {
                $cleanedSettings[] = 'contact.email';
                if (! $dryRun) {
                    $value = $contact->value;
                    $value['email'] = '';
                    $contact->forceFill(['value' => $value])->save();
                }
            }
        }

        $cta = SiteSetting::query()->where('key', 'cta')->first();
        if ($cta && is_array($cta->value)) {
            $value = $cta->value;
            $changed = false;
            foreach (['booking_note_en' => 'local fixture data', 'booking_note_vi' => 'dữ liệu mẫu local'] as $field => $marker) {
                $current = mb_strtolower((string) ($value[$field] ?? ''));
                if ($current !== '' && str_contains($current, $marker)) {
                    $cleanedSettings[] = 'cta.'.$field;
                    $value[$field] = '';
                    $changed = true;
                }
            }
            if ($changed && ! $dryRun) {
                $cta->forceFill(['value' => $value])->save();
            }
        }

        if (! $dryRun && ($removedReviews > 0 || $cleanedSettings !== [])) {
            foreach (['settings', 'reviews', 'pages', 'sitemap'] as $scope) {
                $cache->bump($scope);
            }
        }

        $prefix = $dryRun ? '[DRY RUN] Would remove' : 'Removed';
        $this->info("{$prefix} {$removedReviews} fixture review(s) and cleaned ".count($cleanedSettings).' placeholder setting field(s).');
        if ($cleanedSettings !== []) {
            $this->line('Cleaned setting fields: '.implode(', ', $cleanedSettings));
        }

        return self::SUCCESS;
    }
}
