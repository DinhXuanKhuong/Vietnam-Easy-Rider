<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\Rental;
use App\Models\RentalTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Throwable;

class PublicRentals
{
    public static function section(Locale $locale): string
    {
        return $locale === Locale::English ? 'motorbike-rental' : 'thue-xe';
    }

    public static function indexUrl(Locale $locale): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => self::section($locale)], absolute: false).'/';
    }

    public static function url(Locale $locale, string $slug): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => self::section($locale).'/'.$slug], absolute: false).'/';
    }

    public static function lessonsUrl(Locale $locale): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => $locale === Locale::English ? 'riding-lessons' : 'day-lai-xe'], absolute: false).'/';
    }

    public static function isLegacyPage(Locale $locale, string $slug): bool
    {
        return View::exists('site.generated.'.$locale->value.'.'.self::section($locale).'.'.$slug.'.index');
    }

    public function catalog(Locale $locale): LengthAwarePaginator
    {
        return RentalTranslation::query()->select('rental_translations.*')
            ->join('rentals', 'rentals.id', '=', 'rental_translations.rental_id')
            ->where('rental_translations.locale', $locale->value)
            ->whereIn('rentals.id', $this->publishedRentalIds())
            ->whereHas('rental', fn (Builder $rental) => $rental->published())
            ->with(['rental.cover.translations'])
            ->orderByDesc('rentals.published_at')
            ->orderBy('rentals.id')
            ->paginate(12);
    }

    private function publishedRentalIds(): array
    {
        try {
            return Cache::remember('rentals.catalog.ids', 30, fn (): array => $this->publishedIds());
        } catch (Throwable $error) {
            report($error);

            return $this->publishedIds();
        }
    }

    public function invalidate(): void
    {
        try {
            Cache::forget('rentals.catalog.ids');
        } catch (Throwable $error) {
            report($error);
        }

        app(SitemapGenerator::class)->invalidate();
    }

    private function publishedIds(): array
    {
        return Rental::query()->published()->pluck('id')->all();
    }
}
