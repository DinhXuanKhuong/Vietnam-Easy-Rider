<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\Tour;
use App\Models\TourTranslation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Throwable;

class PublicTours
{
    public static function section(Locale $locale): string
    {
        return $locale === Locale::English ? 'tours' : 'tour';
    }

    public static function url(Locale $locale, string $slug): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => self::section($locale).'/'.$slug], absolute: false).'/';
    }

    public static function isLegacyPage(Locale $locale, string $slug): bool
    {
        return View::exists('site.generated.'.$locale->value.'.'.self::section($locale).'.'.$slug.'.index');
    }

    /** @return Collection<int, TourTranslation> */
    public function catalog(Locale $locale): Collection
    {
        try {
            $ids = Cache::remember('tours.catalog.ids', 30, fn (): array => $this->publishedIds());
        } catch (Throwable $error) {
            report($error);
            $ids = $this->publishedIds();
        }

        return TourTranslation::query()->where('locale', $locale->value)
            ->whereIn('tour_id', $ids)
            ->whereHas('tour', fn ($query) => $query->published())
            ->orderByDesc('tour_id')->get();
    }

    public function invalidate(): void
    {
        try {
            Cache::forget('tours.catalog.ids');
        } catch (Throwable $error) {
            report($error);
        }
    }

    private function publishedIds(): array
    {
        return Tour::query()->published()->pluck('id')->all();
    }
}
