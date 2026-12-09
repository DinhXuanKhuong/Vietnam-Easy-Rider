<?php

namespace App\Services;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\ArticleCategoryTranslation;
use App\Models\ArticleTranslation;
use App\Models\RentalTranslation;
use App\Models\TourTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Throwable;

class PublicArticles
{
    public static function section(Locale $locale): string
    {
        return 'blog';
    }

    public static function categorySegment(Locale $locale): string
    {
        return $locale === Locale::English ? 'category' : 'danh-muc';
    }

    public static function indexUrl(Locale $locale): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => self::section($locale)], absolute: false).'/';
    }

    public static function url(Locale $locale, string $slug): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => self::section($locale).'/'.$slug], absolute: false).'/';
    }

    public static function categoryUrl(Locale $locale, string $slug): string
    {
        return self::url($locale, self::categorySegment($locale).'/'.$slug);
    }

    public static function isReservedSlug(Locale $locale, string $slug): bool
    {
        if ($slug === self::categorySegment($locale)) {
            return true;
        }

        return View::exists('site.generated.'.$locale->value.'.'.self::section($locale).'.'.$slug.'.index');
    }

    public function filters(array $input): array
    {
        $filters = [];
        $category = $input['category'] ?? null;
        if (is_string($category) && strlen($category) <= 160 && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $category)) {
            $filters['category'] = $category;
        }
        if (is_string($input['q'] ?? null)) {
            $query = Str::limit(trim($input['q']), 100, '');
            if ($query !== '') {
                $filters['q'] = $query;
            }
        }

        return $filters;
    }

    public function catalog(Locale $locale, array $filters, ?ArticleCategoryTranslation $category = null): LengthAwarePaginator
    {
        $query = ArticleTranslation::query()->select('article_translations.*')
            ->join('articles', 'articles.id', '=', 'article_translations.article_id')
            ->where('article_translations.locale', $locale->value)
            ->whereIn('articles.id', $this->publishedArticleIds())
            ->whereHas('article', fn (Builder $article) => $article->published())
            ->with(['article.cover.translations', 'article.category.translations', 'article.author']);

        if ($category) {
            $query->where('articles.article_category_id', $category->article_category_id);
        } elseif (isset($filters['category'])) {
            $query->whereHas('article.category.translations', fn (Builder $translation) => $translation
                ->where('locale', $locale->value)->where('slug', $filters['category']));
        }

        if (isset($filters['q'])) {
            $term = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn (Builder $text) => $text->whereLike('article_translations.title', $term)
                ->orWhereLike('article_translations.excerpt', $term)
                ->orWhereLike('article_translations.body', $term));
        }

        return $query->orderByDesc('articles.is_featured')
            ->orderByDesc('articles.published_at')
            ->orderBy('articles.id')
            ->paginate(12)
            ->appends($filters);
    }

    public function category(Locale $locale, string $slug): ArticleCategoryTranslation
    {
        return $this->categoriesQuery($locale)->where('slug', $slug)->with('category.translations')->firstOrFail();
    }

    /** @return \Illuminate\Support\Collection<string, string> */
    public function categories(Locale $locale): \Illuminate\Support\Collection
    {
        return $this->categoriesQuery($locale)->orderBy('name')->pluck('name', 'slug');
    }

    /** @return Collection<int, TourTranslation> */
    public function relatedTours(Article $article, Locale $locale): Collection
    {
        return TourTranslation::query()->select('tour_translations.*')
            ->join('tours', 'tours.id', '=', 'tour_translations.tour_id')
            ->join('article_tour', 'article_tour.tour_id', '=', 'tours.id')
            ->where('article_tour.article_id', $article->id)
            ->where('tour_translations.locale', $locale->value)
            ->whereHas('tour', fn (Builder $tour) => $tour->published())
            ->with(['tour.cover.translations'])
            ->orderByDesc('tours.is_featured')
            ->orderBy('tours.id')
            ->get();
    }

    /** @return Collection<int, RentalTranslation> */
    public function relatedRentals(Article $article, Locale $locale): Collection
    {
        return RentalTranslation::query()->select('rental_translations.*')
            ->join('rentals', 'rentals.id', '=', 'rental_translations.rental_id')
            ->join('article_rental', 'article_rental.rental_id', '=', 'rentals.id')
            ->where('article_rental.article_id', $article->id)
            ->where('rental_translations.locale', $locale->value)
            ->whereHas('rental', fn (Builder $rental) => $rental->published())
            ->with(['rental.cover.translations'])
            ->orderByDesc('rentals.published_at')
            ->orderBy('rentals.id')
            ->get();
    }

    private function categoriesQuery(Locale $locale): Builder
    {
        return ArticleCategoryTranslation::query()->where('locale', $locale->value)
            ->whereHas('category', fn (Builder $category) => $category
                ->where('status', '!=', PublishStatus::Archived->value)
                ->whereHas('articles', fn (Builder $article) => $article->published()
                    ->whereHas('translations', fn (Builder $translation) => $translation->where('locale', $locale->value))));
    }

    private function publishedArticleIds(): array
    {
        try {
            return Cache::remember('articles.catalog.ids', 30, fn (): array => $this->publishedIds());
        } catch (Throwable $error) {
            report($error);

            return $this->publishedIds();
        }
    }

    public function invalidate(): void
    {
        try {
            Cache::forget('articles.catalog.ids');
        } catch (Throwable $error) {
            report($error);
        }

        app(SitemapGenerator::class)->invalidate();
    }

    private function publishedIds(): array
    {
        return Article::query()->published()->pluck('id')->all();
    }
}
