<?php

namespace App\Services;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Rental;
use App\Models\RentalTranslation;
use App\Support\PriceFormatter;
use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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

    public function catalog(Locale $locale, array $filters = []): LengthAwarePaginator
    {
        $page = max(1, Paginator::resolveCurrentPage());
        if ($page <= 10 && $filters === []) {
            $payload = app(PublicCache::class)->remember(
                'rentals',
                "catalog:v2:{$locale->value}:p{$page}",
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

        return $this->runCatalogQuery($locale, $page, $filters);
    }

    public function filters(array $query): array
    {
        $filters = [];
        foreach (['transmission' => Rental::TRANSMISSIONS, 'type' => Rental::BIKE_TYPES, 'sort' => ['price']] as $key => $options) {
            if (in_array($query[$key] ?? null, $options, true)) {
                $filters[$key] = $query[$key];
            }
        }

        return $filters;
    }

    public function comparisonOptions(Locale $locale): array
    {
        return $this->publishedTranslations($locale)
            ->orderBy('rental_translations.title')
            ->pluck('rental_translations.title', 'rental_translations.rental_id')->all();
    }

    public function compare(Locale $locale, array $ids): Collection
    {
        return $this->publishedTranslations($locale)
            ->whereIn('rental_translations.rental_id', $ids)
            ->with('rental')
            ->get()
            ->sortBy(fn (RentalTranslation $item): int => array_search($item->rental_id, $ids, true))
            ->values();
    }

    public static function inquiryUrl(Locale $locale, int $rentalId): string
    {
        return route('site.page', [
            'locale' => $locale->value, 'page' => $locale->contactPage(),
            'service' => 'hire', 'rental-id' => $rentalId,
        ], absolute: false).'#inquiry-start';
    }

    private function publishedTranslations(Locale $locale): Builder
    {
        return RentalTranslation::query()->select('rental_translations.*')
            ->join('rentals', 'rentals.id', '=', 'rental_translations.rental_id')
            ->where('rental_translations.locale', $locale->value)
            ->where('rentals.status', PublishStatus::Published->value)
            ->whereNotNull('rentals.published_at')
            ->where('rentals.published_at', '<=', now());
    }

    private function runCatalogQuery(Locale $locale, int $page, array $filters = []): LengthAwarePaginator
    {
        $query = $this->publishedTranslations($locale)->select(self::CARD_COLUMNS)->with(['rental.cover.translations']);
        if (isset($filters['transmission'])) {
            $query->where('rentals.transmission', $filters['transmission']);
        }
        if (isset($filters['type'])) {
            $query->where('rentals.bike_type', $filters['type']);
        }
        if (($filters['sort'] ?? null) === 'price') {
            $rate = app(PriceFormatter::class)->vndPerUsd();
            $query->orderByRaw('CASE WHEN rentals.price_vnd IS NULL AND rentals.price_usd IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw($locale === Locale::English
                    ? 'COALESCE(rentals.price_usd, rentals.price_vnd * 1.0 / ?)'
                    : 'CASE WHEN rentals.price_usd IS NOT NULL AND (rentals.price_vnd_estimated = ? OR rentals.price_vnd IS NULL) THEN rentals.price_usd * ? ELSE rentals.price_vnd END',
                    $locale === Locale::English ? [$rate] : [true, $rate]);
        }

        return $query->orderByDesc('rentals.published_at')->orderBy('rentals.id')->paginate(12, ['*'], 'page', $page);
    }

    public function invalidate(): void
    {
        app(PublicCache::class)->bump('rentals');
    }
}
