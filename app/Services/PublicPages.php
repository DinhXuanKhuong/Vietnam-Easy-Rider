<?php

namespace App\Services;

use App\Enums\FaqGroup;
use App\Enums\Locale;
use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Models\Faq;
use App\Models\FaqTranslation;
use App\Models\LessonService;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
use App\Models\RentalTranslation;
use App\Models\Review;
use App\Models\ReviewTranslation;
use App\Models\SiteSetting;
use App\Models\Tour;
use App\Models\TourTranslation;
use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class PublicPages
{
    public static function slug(Locale $locale, PageKey $key): ?string
    {
        return match ($key) {
            PageKey::Home => null,
            PageKey::About => $locale === Locale::English ? 'about' : 'gioi-thieu',
            PageKey::Contact => $locale->contactPage(),
            PageKey::Terms => $locale === Locale::English ? 'terms' : 'dieu-khoan',
            PageKey::Privacy => $locale === Locale::English ? 'privacy' : 'chinh-sach-bao-mat',
        };
    }

    public static function reviewsSlug(Locale $locale): string
    {
        return $locale === Locale::English ? 'reviews' : 'danh-gia';
    }

    public static function faqSlug(Locale $locale): string
    {
        return 'faq';
    }

    public static function searchSlug(Locale $locale): string
    {
        return $locale === Locale::English ? 'search' : 'tim-kiem';
    }

    public static function homeUrl(Locale $locale): string
    {
        return route('site.page', ['locale' => $locale->value], absolute: false).'/';
    }

    public static function pageUrl(Locale $locale, PageKey $key): string
    {
        $slug = self::slug($locale, $key);
        if ($slug === null) {
            return self::homeUrl($locale);
        }

        return route('site.page', ['locale' => $locale->value, 'page' => $slug], absolute: false).'/';
    }

    public static function reviewsUrl(Locale $locale): string
    {
        return route('site.page', ['locale' => $locale->value, 'page' => self::reviewsSlug($locale)], absolute: false).'/';
    }

    public static function faqUrl(Locale $locale, ?FaqGroup $group = null): string
    {
        $base = route('site.page', ['locale' => $locale->value, 'page' => self::faqSlug($locale)], absolute: false).'/';

        return $group ? $base.'?group='.$group->value : $base;
    }

    public static function searchUrl(Locale $locale, ?string $query = null, ?string $type = null): string
    {
        $base = route('site.page', ['locale' => $locale->value, 'page' => self::searchSlug($locale)], absolute: false).'/';
        $params = [];
        if (filled($query)) {
            $params['q'] = $query;
        }
        if (filled($type) && $type !== 'all') {
            $params['type'] = $type;
        }

        return $params === [] ? $base : $base.'?'.http_build_query($params);
    }

    public function page(Locale $locale, PageKey $key): ?PageTranslation
    {
        $cached = app(PublicCache::class)->remember(
            'pages',
            "page:{$locale->value}:{$key->value}",
            fn (): PageTranslation|false => PageTranslation::query()
                ->where('locale', $locale->value)
                ->whereHas('page', fn (Builder $page) => $page->where('page_key', $key->value)->published())
                ->with('page.translations')
                ->first() ?? false,
        );

        return $cached instanceof PageTranslation ? $cached : null;
    }

    public function hasLiveHomeContent(): bool
    {
        return (bool) app(PublicCache::class)->remember(
            'home',
            'has_live_content',
            fn (): bool => Page::query()->where('page_key', PageKey::Home->value)->published()->exists()
                || SiteSetting::query()->exists()
                || Tour::query()->published()->exists()
                || Rental::query()->published()->exists()
                || LessonService::query()->published()->exists()
                || Article::query()->published()->exists()
                || Review::query()->visible()->exists()
                || Faq::query()->visible()->exists(),
        );
    }

    /** @return array<string, mixed> */
    public function homeData(Locale $locale): array
    {
        return app(PublicCache::class)->remember('home', "data:{$locale->value}", function () use ($locale): array {
            $settings = app(SiteSettings::class)->all();
            $now = now();

            $featuredTours = TourTranslation::query()->select([
                'tour_translations.id',
                'tour_translations.tour_id',
                'tour_translations.locale',
                'tour_translations.slug',
                'tour_translations.title',
                'tour_translations.excerpt',
                'tour_translations.start_location',
                'tour_translations.end_location',
            ])
                ->join('tours', 'tours.id', '=', 'tour_translations.tour_id')
                ->where('tour_translations.locale', $locale->value)
                ->where('tours.status', PublishStatus::Published->value)
                ->whereNotNull('tours.published_at')
                ->where('tours.published_at', '<=', $now)
                ->with(['tour.cover.translations'])
                ->orderByDesc('tours.is_featured')
                ->orderByDesc('tours.published_at')
                ->orderBy('tours.id')
                ->limit(3)
                ->get();

            $featuredRentalSlugs = ['honda-crf300l', 'suzuki-en', 'honda-air-blade'];
            $featuredRentalRanks = RentalPublicSlug::query()->select('rental_id')
                ->selectRaw('MIN(CASE slug WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 END) AS home_rank', $featuredRentalSlugs)
                ->where('locale', Locale::English->value)
                ->whereIn('slug', $featuredRentalSlugs)
                ->groupBy('rental_id');

            $featuredRentals = RentalTranslation::query()->select([
                'rental_translations.id',
                'rental_translations.rental_id',
                'rental_translations.locale',
                'rental_translations.slug',
                'rental_translations.title',
                'rental_translations.excerpt',
            ])
                ->join('rentals', 'rentals.id', '=', 'rental_translations.rental_id')
                ->leftJoinSub($featuredRentalRanks, 'featured_rental_ranks', 'featured_rental_ranks.rental_id', '=', 'rentals.id')
                ->where('rental_translations.locale', $locale->value)
                ->where('rentals.status', PublishStatus::Published->value)
                ->whereNotNull('rentals.published_at')
                ->where('rentals.published_at', '<=', $now)
                ->with(['rental.cover.translations'])
                ->orderByRaw('COALESCE(featured_rental_ranks.home_rank, 4)')
                ->orderByDesc('rentals.published_at')
                ->orderBy('rentals.id')
                ->limit(3)
                ->get();

            $lessonService = app(PublicLessons::class)->published();
            $lessonTranslation = $lessonService?->translation($locale);

            $featuredArticles = ArticleTranslation::query()->select([
                'article_translations.id',
                'article_translations.article_id',
                'article_translations.locale',
                'article_translations.slug',
                'article_translations.title',
                'article_translations.excerpt',
            ])
                ->join('articles', 'articles.id', '=', 'article_translations.article_id')
                ->where('article_translations.locale', $locale->value)
                ->where('articles.status', PublishStatus::Published->value)
                ->whereNotNull('articles.published_at')
                ->where('articles.published_at', '<=', $now)
                ->with(['article.cover.translations', 'article.category.translations'])
                ->orderByDesc('articles.is_featured')
                ->orderByDesc('articles.published_at')
                ->orderBy('articles.id')
                ->limit(3)
                ->get();

            $featuredReviews = ReviewTranslation::query()->select('review_translations.*')
                ->join('reviews', 'reviews.id', '=', 'review_translations.review_id')
                ->where('review_translations.locale', $locale->value)
                ->where('reviews.is_visible', true)
                ->with('review')
                ->orderByDesc('reviews.is_featured')
                ->orderBy('reviews.sort_order')
                ->orderByDesc('reviews.reviewed_on')
                ->orderByDesc('reviews.id')
                ->limit(3)
                ->get();

            $featuredFaqs = FaqTranslation::query()->select('faq_translations.*')
                ->join('faqs', 'faqs.id', '=', 'faq_translations.faq_id')
                ->where('faq_translations.locale', $locale->value)
                ->where('faqs.is_visible', true)
                ->withAvailableTour()
                ->with('faq.tour.translations')
                ->orderBy('faqs.sort_order')
                ->orderBy('faqs.id')
                ->limit(5)
                ->get();

            return [
                'homePage' => $this->page($locale, PageKey::Home),
                'heroMedia' => $this->siteMedia($settings['hero']['image_media_id'] ?? null),
                'featuredTours' => $featuredTours,
                'featuredRentals' => $featuredRentals,
                'lessonService' => $lessonTranslation ? $lessonService : null,
                'lessonTranslation' => $lessonTranslation,
                'featuredArticles' => $featuredArticles,
                'featuredReviews' => $featuredReviews,
                'featuredFaqs' => $featuredFaqs,
            ];
        });
    }

    public function reviews(Locale $locale): LengthAwarePaginator
    {
        $page = max(1, Paginator::resolveCurrentPage());
        if ($page <= 10) {
            $payload = app(PublicCache::class)->remember(
                'reviews',
                "list:{$locale->value}:p{$page}",
                function () use ($locale, $page): array {
                    $paginator = $this->runReviewsQuery($locale, $page);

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

        return $this->runReviewsQuery($locale, $page);
    }

    /** @return Collection<int, FaqTranslation> */
    public function faqs(Locale $locale, ?FaqGroup $group = null): Collection
    {
        $groupKey = $group?->value ?? 'all';

        return app(PublicCache::class)->remember(
            'faqs',
            "list:{$locale->value}:{$groupKey}",
            function () use ($locale, $group): Collection {
                $query = FaqTranslation::query()->select('faq_translations.*')
                    ->join('faqs', 'faqs.id', '=', 'faq_translations.faq_id')
                    ->where('faq_translations.locale', $locale->value)
                    ->where('faqs.is_visible', true)
                    ->withAvailableTour()
                    ->with('faq.tour.translations');

                if ($group) {
                    $query->where('faqs.group', $group->value);
                }

                return $query->orderBy('faqs.sort_order')
                    ->orderBy('faqs.id')
                    ->get();
            },
        );
    }

    /** @return list<FaqGroup> */
    public function faqGroups(Locale $locale): array
    {
        return app(PublicCache::class)->remember('faqs', "groups:{$locale->value}", function () use ($locale): array {
            $groups = Faq::query()
                ->visible()
                ->whereHas('translations', fn (Builder $t) => $t->where('locale', $locale->value))
                ->distinct()
                ->pluck('group')
                ->all();

            $present = [];
            foreach (FaqGroup::cases() as $case) {
                if (in_array($case, $groups, true) || in_array($case->value, $groups, true)) {
                    $present[] = $case;
                }
            }

            return $present;
        });
    }

    public function siteMedia(mixed $id): ?Media
    {
        if (! is_int($id) || $id <= 0) {
            return null;
        }

        $cached = app(PublicCache::class)->remember(
            'settings',
            "media:{$id}",
            fn (): Media|false => Media::query()->publiclyAvailable()->with('translations')->find($id) ?? false,
        );

        return $cached instanceof Media ? $cached : null;
    }

    private function runReviewsQuery(Locale $locale, int $page): LengthAwarePaginator
    {
        return ReviewTranslation::query()->select('review_translations.*')
            ->join('reviews', 'reviews.id', '=', 'review_translations.review_id')
            ->where('review_translations.locale', $locale->value)
            ->where('reviews.is_visible', true)
            ->with('review')
            ->orderByDesc('reviews.is_featured')
            ->orderBy('reviews.sort_order')
            ->orderByDesc('reviews.reviewed_on')
            ->orderByDesc('reviews.id')
            ->paginate(12, ['*'], 'page', $page);
    }
}
