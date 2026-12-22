<?php

namespace App\Services;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\RegionTranslation;
use App\Models\Tour;
use App\Models\TourCategoryTranslation;
use App\Models\TourTranslation;
use App\Support\PriceFormatter;
use App\Support\PublicCache;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class PublicTours
{
    public const PLANNER_DESTINATIONS = ['da_lat', 'nha_trang', 'hoi_an', 'mui_ne', 'mang_den', 'other'];

    public const PLANNER_DURATIONS = ['1', '2-3', '4-5', '6+'];

    public const PLANNER_INTERESTS = ['waterfalls', 'coffee', 'food', 'mountains', 'culture', 'photography'];

    public static function plannerSlug(Locale $locale): string
    {
        return $locale === Locale::English ? 'plan-your-tour' : 'thiet-ke-hanh-trinh';
    }

    public static function plannerUrl(Locale $locale): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => self::plannerSlug($locale)], absolute: false);
    }

    public static function plannerRows(array $plan, Locale $locale): array
    {
        $key = $locale->value;
        $destination = $plan['destination'] === 'other'
            ? $plan['other']
            : __('planner.destinations.'.$plan['destination'], [], $key);
        $rows = [
            __('planner.destination', [], $key) => $destination,
            __('planner.duration', [], $key) => __('planner.durations.'.$plan['duration'], [], $key),
        ];
        if ($plan['interests'] !== []) {
            $rows[__('planner.interests_label', [], $key)] = implode(', ', array_map(
                fn (string $interest): string => __('planner.interests.'.$interest, [], $key),
                $plan['interests'],
            ));
        }

        return $rows;
    }

    /** @var list<string> */
    private const CARD_COLUMNS = [
        'tour_translations.id',
        'tour_translations.tour_id',
        'tour_translations.locale',
        'tour_translations.slug',
        'tour_translations.title',
        'tour_translations.excerpt',
        'tour_translations.highlights',
        'tour_translations.start_location',
        'tour_translations.end_location',
    ];

    public static function section(Locale $locale): string
    {
        return $locale === Locale::English ? 'tours' : 'tour';
    }

    public static function url(Locale $locale, string $slug): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => self::section($locale).'/'.$slug], absolute: false).'/';
    }

    public static function indexUrl(Locale $locale): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => self::section($locale)], absolute: false).'/';
    }

    public static function categorySegment(Locale $locale): string
    {
        return $locale === Locale::English ? 'category' : 'danh-muc';
    }

    public static function categoryUrl(Locale $locale, string $slug): string
    {
        return self::url($locale, self::categorySegment($locale).'/'.$slug);
    }

    public static function isLegacyPage(Locale $locale, string $slug): bool
    {
        return View::exists('site.generated.'.$locale->value.'.'.self::section($locale).'.'.$slug.'.index');
    }

    public function filters(array $input): array
    {
        $filters = [];
        foreach (['region', 'category'] as $key) {
            $value = $input[$key] ?? null;
            if (is_string($value) && strlen($value) <= 160 && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $value)) {
                $filters[$key] = $value;
            }
        }
        foreach (['duration' => ['1', '2-3', '4+'], 'sort' => ['price', 'duration'], 'format' => ['easy-rider', 'self-riding']] as $key => $values) {
            if (in_array($input[$key] ?? null, $values, true)) {
                $filters[$key] = $input[$key];
            }
        }
        if (($input['priced_only'] ?? null) === '1') {
            $filters['priced_only'] = '1';
        }
        $destination = $input['destination'] ?? null;
        if (is_string($destination) && mb_strlen($destination) <= 255 && trim($destination) !== '') {
            $filters['destination'] = trim($destination);
        }
        foreach (['min_price', 'max_price'] as $key) {
            $amount = $input[$key] ?? null;
            if (is_string($amount) && preg_match('/\A[0-9]{1,12}\z/', $amount)) {
                $filters[$key] = (int) $amount;
            }
        }
        if (is_string($input['q'] ?? null)) {
            $query = Str::limit(trim($input['q']), 100, '');
            if ($query !== '') {
                $filters['q'] = $query;
            }
        }

        return $filters;
    }

    public function catalog(Locale $locale, array $filters, ?TourCategoryTranslation $category = null): LengthAwarePaginator
    {
        $page = max(1, Paginator::resolveCurrentPage());
        if ($filters === [] && $page <= 10) {
            $catKey = $category ? (string) $category->tour_category_id : 'all';
            $payload = app(PublicCache::class)->remember(
                'tours',
                "catalog:v3:{$locale->value}:{$catKey}:p{$page}",
                function () use ($locale, $category, $page): array {
                    $paginator = $this->runCatalogQuery($locale, [], $category, $page);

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

        return $this->runCatalogQuery($locale, $filters, $category, $page);
    }

    public function category(Locale $locale, string $slug): TourCategoryTranslation
    {
        return $this->categories($locale)->where('slug', $slug)->with('category.translations')->firstOrFail();
    }

    public function choices(Locale $locale): array
    {
        return app(PublicCache::class)->remember('tours', "choices:v2:{$locale->value}", fn (): array => [
            'regions' => RegionTranslation::query()->where('locale', $locale->value)
                ->whereHas('region.tours', fn (Builder $tour) => $tour->published())
                ->orderBy('name')->pluck('name', 'slug'),
            'categories' => $this->categories($locale)->orderBy('name')->pluck('name', 'slug'),
            'destinations' => TourTranslation::query()->where('locale', $locale->value)
                ->whereHas('tour', fn (Builder $tour) => $tour->published())
                ->whereNotNull('end_location')->where('end_location', '!=', '')
                ->distinct()->orderBy('end_location')->pluck('end_location'),
        ]);
    }

    /** @return Collection<int, TourTranslation> */
    public function related(Tour $tour, Locale $locale): Collection
    {
        return app(PublicCache::class)->remember(
            'tours',
            "related:v3:{$locale->value}:{$tour->id}",
            fn (): Collection => $this->cardQuery($locale)->where('tours.id', '!=', $tour->id)
                ->where(fn (Builder $query) => $query->where('tours.tour_category_id', $tour->tour_category_id)
                    ->orWhere('tours.region_id', $tour->region_id))
                ->orderByDesc('tours.is_featured')->orderByDesc('tours.published_at')->orderBy('tours.id')
                ->limit(4)->get(),
        );
    }

    /** @return Collection<int, TourTranslation> */
    public function featured(Locale $locale): Collection
    {
        return app(FeaturedTours::class)->order($this->cardQuery($locale))
            ->selectRaw('COUNT(*) OVER () AS catalog_total')
            ->orderBy('tours.id')->limit(FeaturedTours::LIMIT)->get();
    }

    public function catalogCount(Locale $locale, array $filters, ?TourCategoryTranslation $category): int
    {
        return $this->catalogQuery($locale, $filters, $category)->reorder()->count('tours.id');
    }

    private function runCatalogQuery(Locale $locale, array $filters, ?TourCategoryTranslation $category, int $page): LengthAwarePaginator
    {
        return $this->catalogQuery($locale, $filters, $category)
            ->orderBy('tours.id')->paginate(12, ['*'], 'page', $page)->appends($filters);
    }

    private function catalogQuery(Locale $locale, array $filters, ?TourCategoryTranslation $category): Builder
    {
        $query = $this->cardQuery($locale);
        if ($category) {
            $query->where('tours.tour_category_id', $category->tour_category_id);
        } elseif (isset($filters['category'])) {
            $query->whereHas('tour.category.translations', fn (Builder $translation) => $translation
                ->where('locale', $locale->value)->where('slug', $filters['category']));
        }
        if (isset($filters['region'])) {
            $query->whereHas('tour.region.translations', fn (Builder $translation) => $translation
                ->where('locale', $locale->value)->where('slug', $filters['region']));
        }
        if (isset($filters['destination'])) {
            $query->where('tour_translations.end_location', $filters['destination']);
        }
        match ($filters['format'] ?? null) {
            'easy-rider' => $query->where('tours.easy_rider', true),
            'self-riding' => $query->where('tours.self_riding', true),
            default => null,
        };
        $price = $locale === Locale::English
            ? 'COALESCE(tours.price_usd, ROUND(tours.price_vnd * 1.0 / ?))'
            : 'tours.price_vnd';
        $priceBindings = $locale === Locale::English ? [app(PriceFormatter::class)->vndPerUsd()] : [];
        if (isset($filters['priced_only']) || isset($filters['min_price']) || isset($filters['max_price'])) {
            $query->where('tours.quote_only', false)->whereRaw("$price IS NOT NULL", $priceBindings);
            if (isset($filters['min_price'])) {
                $query->whereRaw("$price >= ?", [...$priceBindings, $filters['min_price']]);
            }
            if (isset($filters['max_price'])) {
                $query->whereRaw("$price <= ?", [...$priceBindings, $filters['max_price']]);
            }
        }
        $longestDuration = 'COALESCE(tours.max_duration_days, tours.duration_days)';
        match ($filters['duration'] ?? null) {
            '1' => $query->where('tours.duration_days', 1),
            '2-3' => $query->where('tours.duration_days', '<=', 3)->whereRaw("$longestDuration >= 2"),
            '4+' => $query->whereRaw("$longestDuration >= 4"),
            default => null,
        };
        if (isset($filters['q'])) {
            SearchText::filter($query, SearchText::terms($filters['q']), rank: ! in_array($filters['sort'] ?? null, ['price', 'duration'], true));
        }
        match ($filters['sort'] ?? null) {
            'price' => $query
                ->orderByRaw("CASE WHEN tours.quote_only OR $price IS NULL THEN 1 ELSE 0 END", $priceBindings)
                ->orderByRaw($price, $priceBindings),
            'duration' => $query->orderBy('tours.duration_days'),
            default => app(FeaturedTours::class)->order($query),
        };

        return $query;
    }

    private function categories(Locale $locale): Builder
    {
        return TourCategoryTranslation::query()->where('locale', $locale->value)
            ->whereHas('category.tours', fn (Builder $tour) => $tour->published()
                ->whereHas('translations', fn (Builder $translation) => $translation->where('locale', $locale->value)));
    }

    public function cardQuery(Locale $locale): Builder
    {
        return TourTranslation::query()->select(self::CARD_COLUMNS)
            ->join('tours', 'tours.id', '=', 'tour_translations.tour_id')
            ->where('tour_translations.locale', $locale->value)
            ->where('tours.status', PublishStatus::Published->value)
            ->whereNotNull('tours.published_at')
            ->where('tours.published_at', '<=', now())
            ->with([
                'tour.cover.translations',
                'tour.stops' => fn ($stops) => $stops->where('position', '>', 1)
                    ->whereHas('translations', fn (Builder $texts) => $texts->where('locale', $locale->value))
                    ->with(['translations' => fn ($texts) => $texts->where('locale', $locale->value)])
                    ->limit(2),
            ]);
    }

    public function invalidate(): void
    {
        app(PublicCache::class)->bump('tours');
    }
}
