<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\RegionTranslation;
use App\Models\Tour;
use App\Models\TourCategoryTranslation;
use App\Models\TourTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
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
        foreach (['duration' => ['1', '2-3', '4+'], 'sort' => ['price', 'duration']] as $key => $values) {
            if (in_array($input[$key] ?? null, $values, true)) {
                $filters[$key] = $input[$key];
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
        $query = $this->localizedTours($locale)->whereIn('tours.id', $this->publishedTourIds());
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
        match ($filters['duration'] ?? null) {
            '1' => $query->where('tours.duration_days', 1),
            '2-3' => $query->whereBetween('tours.duration_days', [2, 3]),
            '4+' => $query->where('tours.duration_days', '>=', 4),
            default => null,
        };
        if (isset($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $text) => $text->whereLike('tour_translations.title', $term)
                ->orWhereLike('tour_translations.excerpt', $term)->orWhereLike('tour_translations.body', $term));
        }
        match ($filters['sort'] ?? null) {
            'price' => $query->orderBy('tours.price_vnd'),
            'duration' => $query->orderBy('tours.duration_days'),
            default => $query->orderByDesc('tours.is_featured')->orderByDesc('tours.published_at'),
        };

        return $query->orderBy('tours.id')->paginate(12)->appends($filters);
    }

    public function category(Locale $locale, string $slug): TourCategoryTranslation
    {
        return $this->categories($locale)->where('slug', $slug)->with('category.translations')->firstOrFail();
    }

    public function choices(Locale $locale): array
    {
        return [
            'regions' => RegionTranslation::query()->where('locale', $locale->value)
                ->whereHas('region.tours', fn (Builder $tour) => $tour->published())
                ->orderBy('name')->pluck('name', 'slug'),
            'categories' => $this->categories($locale)->orderBy('name')->pluck('name', 'slug'),
        ];
    }

    /** @return Collection<int, TourTranslation> */
    public function related(Tour $tour, Locale $locale): Collection
    {
        return $this->localizedTours($locale)->where('tours.id', '!=', $tour->id)
            ->where(fn (Builder $query) => $query->where('tours.tour_category_id', $tour->tour_category_id)
                ->orWhere('tours.region_id', $tour->region_id))
            ->orderByDesc('tours.is_featured')->orderByDesc('tours.published_at')->orderBy('tours.id')
            ->limit(4)->get();
    }

    private function categories(Locale $locale): Builder
    {
        return TourCategoryTranslation::query()->where('locale', $locale->value)
            ->whereHas('category.tours', fn (Builder $tour) => $tour->published()
                ->whereHas('translations', fn (Builder $translation) => $translation->where('locale', $locale->value)));
    }

    private function localizedTours(Locale $locale): Builder
    {
        return TourTranslation::query()->select('tour_translations.*')
            ->join('tours', 'tours.id', '=', 'tour_translations.tour_id')
            ->where('tour_translations.locale', $locale->value)
            ->whereHas('tour', fn (Builder $tour) => $tour->published())
            ->with(['tour.cover.translations']);
    }

    private function publishedTourIds(): array
    {
        try {
            return Cache::remember('tours.catalog.ids', 30, fn (): array => $this->publishedIds());
        } catch (Throwable $error) {
            report($error);

            return $this->publishedIds();
        }
    }

    public function invalidate(): void
    {
        try {
            Cache::forget('tours.catalog.ids');
        } catch (Throwable $error) {
            report($error);
        }

        app(SitemapGenerator::class)->invalidate();
    }

    private function publishedIds(): array
    {
        return Tour::query()->published()->pluck('id')->all();
    }
}
