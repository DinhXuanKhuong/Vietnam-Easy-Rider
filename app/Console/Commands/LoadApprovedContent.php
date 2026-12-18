<?php

namespace App\Console\Commands;

use App\Enums\AdminRole;
use App\Models\User;
use App\Services\ApprovedContentLoader;
use Illuminate\Console\Command;

class LoadApprovedContent extends Command
{
    protected $signature = 'content:load-approved
        {--owner= : Email of the Owner admin account used to record publication audit logs}
        {--media-dir= : Optional override path to Owner-approved media assets}
        {--bmt-routes-only : Load only the countryside and Da Lat tour routes}
        {--multi-day-collection : Publish only the seven multi-day itineraries with pricing by request}
        {--rental-fleet : Publish only the seven motorbikes from the original rental catalogue}
        {--da-lat-reviews : Import only the approved review excerpts from the original Da Lat website}';

    protected $description = 'Idempotently load Owner-approved bilingual content and structured drafts for launch review';

    public function handle(ApprovedContentLoader $loader): int
    {
        $ownerEmail = $this->option('owner');
        $ownerQuery = User::query()->where(function ($query): void {
            $query->where('admin_role', AdminRole::Owner->value)
                ->orWhere('is_admin', true);
        });

        if (is_string($ownerEmail) && $ownerEmail !== '') {
            $ownerQuery->where('email', $ownerEmail);
        }

        $owner = $ownerQuery->orderBy('id')->first();
        if (! $owner instanceof User) {
            $this->error('No Owner admin account found. Create one first with `php artisan site:create-admin --role=owner`.');

            return self::FAILURE;
        }

        $mediaDir = $this->option('media-dir');
        $routesOnly = (bool) $this->option('bmt-routes-only');
        $multiDay = (bool) $this->option('multi-day-collection');
        $rentalFleet = (bool) $this->option('rental-fleet');
        $daLatReviews = (bool) $this->option('da-lat-reviews');
        if (count(array_filter([$routesOnly, $multiDay, $rentalFleet, $daLatReviews])) > 1) {
            $this->error('Choose one content import option.');

            return self::INVALID;
        }

        if ($daLatReviews) {
            $this->info('Published '.$loader->loadDaLatReviews($owner).' new Da Lat review excerpts.');

            return self::SUCCESS;
        }

        if ($rentalFleet) {
            $rentals = $loader->loadRentalFleet($owner);
            $this->info('Published '.count($rentals).' rental models.');
            foreach ($rentals as $slug) {
                $this->line('/en/motorbike-rental/'.$slug.'/');
            }

            return self::SUCCESS;
        }

        if ($multiDay) {
            $created = $loader->loadMultiDayCollection($owner, $mediaDir ?: public_path('site-preview/media'));
            $this->info('Published '.count($created).' new tour pages.');
            foreach ($created as $slug) {
                $this->line('/en/tours/'.$slug.'/');
            }

            return self::SUCCESS;
        }
        $summary = $loader->load($owner, is_string($mediaDir) && $mediaDir !== '' ? $mediaDir : null, $routesOnly);

        $this->info('Owner-approved content and structured drafts synced successfully.');
        $this->table(
            ['Category', 'Result'],
            [
                ['Media synced', (string) $summary['media_synced']],
                ['Published tours', (string) count($summary['published_tours']).' (IDs: '.implode(', ', $summary['published_tours']).')'],
                ['Draft tours (awaiting Owner price)', (string) count($summary['draft_tours'])],
                ...($routesOnly ? [] : [
                    ['Published rentals', (string) count($summary['published_rentals']).' (IDs: '.implode(', ', $summary['published_rentals']).')'],
                    ['Published lesson service', '#'.$summary['published_lesson_id']],
                    ['Published pages', implode(', ', $summary['published_pages'])],
                    ['Draft legal pages', implode(', ', $summary['draft_pages']) ?: 'none (all published)'],
                    ['Visible FAQs', (string) $summary['visible_faqs']],
                    [$summary['article_published'] ? 'Published guide article' : 'Unpublished guide article', '#'.$summary['article_id']],
                    ['Sourced guest review', '#'.$summary['review_id']],
                ]),
            ],
        );

        return self::SUCCESS;
    }
}
