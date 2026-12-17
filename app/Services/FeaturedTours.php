<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\SiteSetting;
use App\Models\Tour;
use App\Models\TourPublicSlug;
use App\Models\User;
use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FeaturedTours
{
    public const LIMIT = 3;

    private const SETTINGS_KEY = 'featured_tour_order';

    private const DEFAULT_SLUGS = [
        'buon-ma-thuot-to-da-lat-2-days',
        'buon-ma-thuot-countryside-tour',
        'buon-ma-thuot-to-nha-trang-2-days',
    ];

    /** @return list<int> */
    public function ids(): array
    {
        $setting = SiteSetting::query()->where('key', self::SETTINGS_KEY)->first();
        if ($setting !== null) {
            return $setting->value;
        }

        $publishedSlugs = TourPublicSlug::query()->where('locale', Locale::English->value)
            ->whereIn('slug', self::DEFAULT_SLUGS)
            ->pluck('tour_id', 'slug');

        $ids = [];
        foreach (self::DEFAULT_SLUGS as $slug) {
            if ($publishedSlugs->has($slug)) {
                $ids[] = (int) $publishedSlugs[$slug];
            }
        }

        return $ids;
    }

    public function order(Builder $query): Builder
    {
        $ids = $this->ids();
        if ($ids !== []) {
            $positions = array_map(static fn (int $index): string => 'WHEN ? THEN '.$index, array_keys($ids));
            $query->orderByRaw('CASE tours.id '.implode(' ', $positions).' ELSE '.count($ids).' END', $ids);
        }

        return $query->orderBy('tours.quote_only')
            ->orderByDesc('tours.is_featured')
            ->orderByDesc('tours.published_at');
    }

    /** @param list<int|string> $ids */
    public function save(User $actor, array $ids): void
    {
        Gate::forUser($actor)->authorize('manage', SiteSetting::class);

        Validator::make(['tours' => $ids], [
            'tours' => ['present', 'array', 'max:'.self::LIMIT],
            'tours.*' => ['required', 'integer', 'distinct', 'min:1'],
        ])->validate();
        $ids = array_values(array_map('intval', $ids));

        DB::transaction(function () use ($actor, $ids): void {
            $published = Tour::query()->published()->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck('id');
            if ($published->count() !== count($ids)) {
                throw ValidationException::withMessages(['tours' => 'Only published tours can be selected. Reopen this dialog to refresh the list.']);
            }

            $setting = SiteSetting::query()->updateOrCreate(['key' => self::SETTINGS_KEY], ['value' => $ids]);
            if ($setting->wasRecentlyCreated || $setting->wasChanged('value')) {
                DB::table('audit_logs')->insert([
                    'actor_id' => $actor->id,
                    'action' => 'tours.featured_order.update',
                    'entity_type' => 'site_settings',
                    'entity_id' => $setting->id,
                    'safe_changes' => json_encode(['tour_ids' => $ids], JSON_THROW_ON_ERROR),
                ]);

                app(PublicCache::class)->bumpAfterCommit('tours');
            }
        }, 3);
    }
}
