<?php

namespace App\Services;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\RentalTranslation;
use App\Support\PublicCache;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;

class PublicRentals
{
    /** @var list<string> */
    private const CARD_COLUMNS = [
        'rental_translations.id',
        'rental_translations.rental_id',
        'rental_translations.locale',
        'rental_translations.slug',
        'rental_translations.title',
        'rental_translations.excerpt',
    ];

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
        $page = max(1, Paginator::resolveCurrentPage());
        if ($page <= 10) {
            $payload = app(PublicCache::class)->remember(
                'rentals',
                "catalog:{$locale->value}:p{$page}",
                function () use ($locale, $page): array {
                    $paginator = $this->runCatalogQuery($locale, $page);

                    return [
                        'items' => $paginator->items(),
                        'total' => $paginator->total(),
                        'perPage' => $paginator->perPage(),
                        'page' => $paginator->currentPage(),
                    ];
                },
            );

            return new LengthAwarePaginator(
                $payload['items'],
                $payload['total'],
                $payload['perPage'],
                $payload['page'],
                ['path' => Paginator::resolveCurrentPath()],
            );
        }

        return $this->runCatalogQuery($locale, $page);
    }

    private function runCatalogQuery(Locale $locale, int $page): LengthAwarePaginator
    {
        return RentalTranslation::query()->select(self::CARD_COLUMNS)
            ->join('rentals', 'rentals.id', '=', 'rental_translations.rental_id')
            ->where('rental_translations.locale', $locale->value)
            ->where('rentals.status', PublishStatus::Published->value)
            ->whereNotNull('rentals.published_at')
            ->where('rentals.published_at', '<=', now())
            ->with(['rental.cover.translations'])
            ->orderByDesc('rentals.published_at')
            ->orderBy('rentals.id')
            ->paginate(12, ['*'], 'page', $page);
    }

    public function invalidate(): void
    {
        app(PublicCache::class)->bump('rentals');
    }
}
