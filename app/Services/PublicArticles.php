<?php

namespace App\Services;

use App\Enums\Locale;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\ArticleCategoryTranslation;
use App\Models\ArticleTranslation;
use App\Models\RentalTranslation;
use App\Models\TourTranslation;
use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class PublicArticles
{
    /** @var list<string> */
    private const CARD_COLUMNS = [
        'article_translations.id',
        'article_translations.article_id',
        'article_translations.locale',
        'article_translations.slug',
        'article_translations.title',
        'article_translations.excerpt',
    ];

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
        $page = max(1, Paginator::resolveCurrentPage());
        if ($filters === [] && $page <= 10) {
            $catKey = $category ? (string) $category->article_category_id : 'all';
            $payload = app(PublicCache::class)->remember(
                'articles',
                "catalog:{$locale->value}:{$catKey}:p{$page}",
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

    public function category(Locale $locale, string $slug): ArticleCategoryTranslation
    {
        return $this->categoriesQuery($locale)->where('slug', $slug)->with('category.translations')->firstOrFail();
    }

    /** @return \Illuminate\Support\Collection<string, string> */
    public function categories(Locale $locale): \Illuminate\Support\Collection
    {
        return app(PublicCache::class)->remember(
            'articles',
            "categories:{$locale->value}",
            fn () => $this->categoriesQuery($locale)->orderBy('name')->pluck('name', 'slug'),
        );
    }

    /** @return Collection<int, TourTranslation> */
    public function relatedTours(Article $article, Locale $locale): Collection
    {
        return app(PublicCache::class)->rememberComposite(
            ['articles', 'tours'],
            "related_tours:v2:{$locale->value}:{$article->id}",
            fn (): Collection => app(PublicTours::class)->cardQuery($locale)
                ->join('article_tour', 'article_tour.tour_id', '=', 'tours.id')
                ->where('article_tour.article_id', $article->id)
                ->orderByDesc('tours.is_featured')
                ->orderBy('tours.id')
                ->get(),
        );
    }

    /** @return Collection<int, RentalTranslation> */
    public function relatedRentals(Article $article, Locale $locale): Collection
    {
        return app(PublicCache::class)->rememberComposite(
            ['articles', 'rentals'],
            "related_rentals:{$locale->value}:{$article->id}",
            fn (): Collection => RentalTranslation::query()->select([
                'rental_translations.id',
                'rental_translations.rental_id',
                'rental_translations.locale',
                'rental_translations.slug',
                'rental_translations.title',
                'rental_translations.excerpt',
            ])
                ->join('rentals', 'rentals.id', '=', 'rental_translations.rental_id')
                ->join('article_rental', 'article_rental.rental_id', '=', 'rentals.id')
                ->where('article_rental.article_id', $article->id)
                ->where('rental_translations.locale', $locale->value)
                ->where('rentals.status', PublishStatus::Published->value)
                ->whereNotNull('rentals.published_at')
                ->where('rentals.published_at', '<=', now())
                ->with(['rental.cover.translations'])
                ->orderByDesc('rentals.published_at')
                ->orderBy('rentals.id')
                ->get(),
        );
    }

    private function runCatalogQuery(Locale $locale, array $filters, ?ArticleCategoryTranslation $category, int $page): LengthAwarePaginator
    {
        $query = ArticleTranslation::query()->select(self::CARD_COLUMNS)
            ->join('articles', 'articles.id', '=', 'article_translations.article_id')
            ->where('article_translations.locale', $locale->value)
            ->where('articles.status', PublishStatus::Published->value)
            ->whereNotNull('articles.published_at')
            ->where('articles.published_at', '<=', now())
            ->with(['article.cover.translations', 'article.category.translations']);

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
            ->paginate(12, ['*'], 'page', $page)
            ->appends($filters);
    }

    private function categoriesQuery(Locale $locale): Builder
    {
        return ArticleCategoryTranslation::query()->where('locale', $locale->value)
            ->whereHas('category', fn (Builder $category) => $category
                ->where('status', '!=', PublishStatus::Archived->value)
                ->whereHas('articles', fn (Builder $article) => $article->published()
                    ->whereHas('translations', fn (Builder $translation) => $translation->where('locale', $locale->value))));
    }

    /** @return Collection<int, ArticleTranslation> */
    public function destinationGuides(Locale $locale): Collection
    {
        return app(PublicCache::class)->remember('articles', "destinations:{$locale->value}", fn (): Collection => ArticleTranslation::query()
            ->where('locale', $locale->value)
            ->whereHas('article', fn (Builder $article) => $article->published()->whereNotNull('destination_key'))
            ->with('article.cover.translations')
            ->get()
            ->sortBy(fn (ArticleTranslation $translation): int => array_search(
                $translation->article->destination_key,
                array_keys(__('destinations.names', locale: 'en')),
                true,
            ) ?: 0)
            ->values());
    }

    /** @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, ArticleTranslation>> */
    public function destinationLinksByTour(Locale $locale): \Illuminate\Support\Collection
    {
        return app(PublicCache::class)->remember('articles', "destination_links:{$locale->value}", fn () => ArticleTranslation::query()
            ->select(['article_translations.article_id', 'article_translations.title', 'article_translations.slug', 'article_tour.tour_id'])
            ->join('article_tour', 'article_tour.article_id', '=', 'article_translations.article_id')
            ->where('article_translations.locale', $locale->value)
            ->whereHas('article', fn (Builder $article) => $article->published()->whereNotNull('destination_key'))
            ->orderBy('article_translations.article_id')
            ->get()
            ->groupBy('tour_id'));
    }

    public function invalidate(): void
    {
        app(PublicCache::class)->bump('articles');
    }
}
