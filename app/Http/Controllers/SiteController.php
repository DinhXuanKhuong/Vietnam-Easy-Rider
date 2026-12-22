<?php

namespace App\Http\Controllers;

use App\Enums\InquiryService;
use App\Enums\Locale;
use App\Enums\PageKey;
use App\Models\ArticleCategoryTranslation;
use App\Models\RentalTranslation;
use App\Models\TourCategoryTranslation;
use App\Models\TourTranslation;
use App\Services\PublicArticles;
use App\Services\PublicLessons;
use App\Services\PublicPages;
use App\Services\PublicRentals;
use App\Services\PublicSearch;
use App\Services\PublicTours;
use App\Services\SiteSettings;
use App\Support\PriceFormatter;
use App\Support\SeoHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SiteController
{
    public function __invoke(
        Request $request,
        TourPageController $tourPage,
        PublicTours $tours,
        RentalPageController $rentalPage,
        PublicRentals $rentals,
        LessonPageController $lessonPage,
        PublicLessons $lessons,
        ArticlePageController $articlePage,
        PublicArticles $articles,
        PublicPagesController $publicPages,
        PublicPages $pages,
        PublicSearch $search,
        SiteSettings $siteSettings,
        string $locale,
        ?string $page = null,
    ): Response {
        $language = Locale::from($locale);

        if ($page === null) {
            return $publicPages->home($language, $pages, $siteSettings);
        }
        if ($page === PublicTours::plannerSlug($language)) {
            return $publicPages->planner($language, $pages, $siteSettings);
        }
        if ($page === PublicPages::slug($language, PageKey::About)) {
            $about = $publicPages->about($language, $pages, $siteSettings);
            if ($about) {
                return $about;
            }
        }
        if ($page === $language->contactPage()) {
            $contact = $publicPages->contact($language, $this->contactContext($request, $language), $pages, $siteSettings);
            if ($contact) {
                return $contact;
            }
        }
        if ($page === PublicPages::slug($language, PageKey::Terms)) {
            return $publicPages->terms($language, $pages, $siteSettings);
        }
        if ($page === PublicPages::slug($language, PageKey::Privacy)) {
            return $publicPages->privacy($language, $pages, $siteSettings);
        }
        if ($page === PublicPages::reviewsSlug($language)) {
            return $publicPages->reviews($language, $pages, $siteSettings);
        }
        if ($page === PublicPages::faqSlug($language)) {
            return $publicPages->faq($request, $language, $pages, $siteSettings);
        }
        if ($page === PublicPages::searchSlug($language)) {
            return $publicPages->search($request, $language, $pages, $search, $siteSettings);
        }
        $section = PublicTours::section($language);
        $rentalSection = PublicRentals::section($language);
        $lessonSection = PublicLessons::section($language);
        $articleSection = PublicArticles::section($language);
        $segments = explode('/', $page ?? '');
        if ($page === $section) {
            $catalog = $this->catalog($request, $language, $tours);
            if ($catalog) {
                return $catalog;
            }
        }
        if (count($segments) === 3 && $segments[0] === $section && $segments[1] === PublicTours::categorySegment($language)) {
            return $this->catalog($request, $language, $tours, $tours->category($language, $segments[2]));
        }
        if (count($segments) === 2 && $segments[0] === $section) {
            $managed = $tourPage->show($language, $segments[1], $this->tourBookingDefaults($request));
            if ($managed) {
                return $managed;
            }
        }
        if ($page === $rentalSection) {
            $rentalCatalog = $this->rentalCatalog($request, $language, $rentals);
            if ($rentalCatalog) {
                return $rentalCatalog;
            }
        }
        if (count($segments) === 2 && $segments[0] === $rentalSection) {
            $managedRental = $rentalPage->show($language, $segments[1]);
            if ($managedRental) {
                return $managedRental;
            }
        }
        if ($page === $lessonSection) {
            $managedLesson = $lessonPage->show($language, $lessons);
            if ($managedLesson) {
                return $managedLesson;
            }
        }
        if ($page === $articleSection) {
            $articleCatalog = $this->articleCatalog($request, $language, $articles);
            if ($articleCatalog) {
                return $articleCatalog;
            }
        }
        if (count($segments) === 3 && $segments[0] === $articleSection && $segments[1] === PublicArticles::categorySegment($language)) {
            return $this->articleCatalog($request, $language, $articles, $articles->category($language, $segments[2]));
        }
        if (count($segments) === 2 && $segments[0] === $articleSection) {
            $managedArticle = $articlePage->show($language, $segments[1]);
            if ($managedArticle) {
                return $managedArticle;
            }
        }

        $view = 'site.generated.'.$locale.'.'.str_replace('/', '.', $page ?? 'index');
        if ($page !== null) {
            $view .= '.index';
        }

        abort_unless(View::exists($view), 404);

        $isContact = $page === $language->contactPage();
        $context = $isContact ? $this->contactContext($request, $language) : [];

        return response()->view($view, $context)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', $isContact ? 'private, no-store' : 'public, no-cache');
    }

    private function contactContext(Request $request, Locale $language): array
    {
        $locale = $language->value;
        $alternate = $language->alternate();
        $requested = $request->query('service');
        $service = is_string($requested) ? InquiryService::tryFrom($requested) : null;
        $lastService = $request->old('service');
        if ($service === null && is_string($lastService)) {
            $service = InquiryService::tryFrom($lastService);
        }

        $published = TourTranslation::query()->where('locale', $locale)
            ->whereHas('tour', fn ($query) => $query->published())
            ->with('tour:id,easy_rider,self_riding,price_unit,price_usd,price_vnd,quote_only,duration_days,max_duration_days');
        $tour = null;
        $id = $request->query('tour-id');
        if (is_string($id) && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            $tour = (clone $published)->where('tour_id', (int) $id)->first(['tour_id', 'title', 'start_location', 'end_location']);
        }
        $slug = $request->query('tour-slug');
        if (! $tour && is_string($slug) && strlen($slug) <= 160) {
            $tour = $published->where('slug', $slug)->first(['tour_id', 'title', 'start_location', 'end_location']);
        }

        $publishedRentals = RentalTranslation::query()->where('locale', $locale)->whereHas('rental', fn ($query) => $query->published())->with('rental');
        $rental = null;
        $rentalId = $request->query('rental-id');
        if (is_string($rentalId) && filter_var($rentalId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            $rental = (clone $publishedRentals)->where('rental_id', (int) $rentalId)->first(['rental_id', 'title']);
        }
        $rentalSlug = $request->query('rental-slug');
        if (! $rental && is_string($rentalSlug) && strlen($rentalSlug) <= 160) {
            $rental = $publishedRentals->where('slug', $rentalSlug)->first(['rental_id', 'title']);
        }

        $legacy = $request->query('tour');
        $service ??= match (true) {
            $tour !== null || is_string($legacy) => InquiryService::Tours,
            $rental !== null => InquiryService::Hire,
            default => InquiryService::General,
        };
        $contextQuery = $service === InquiryService::General && $requested !== 'general' ? [] : ['service' => $service->value];
        $tour = $service === InquiryService::Tours ? $tour : null;
        $rental = $service === InquiryService::Hire ? $rental : null;

        $title = $tour?->title;
        $rentalTitle = $rental?->title;
        $ridingFormat = null;
        $bookingDefaults = [];
        if ($tour) {
            $contextQuery['tour-id'] = $tour->tour_id;
            $bookingDefaults = $this->tourBookingDefaults($request);
            $contextQuery += $bookingDefaults;
            $ridingFormat = match ($request->query('ride')) {
                'easy-rider' => $tour->tour?->easy_rider ? 'easy_rider' : null,
                'self-riding' => $tour->tour?->self_riding ? 'self_riding' : null,
                default => null,
            };
            if ($ridingFormat !== null) {
                $contextQuery['ride'] = str_replace('_', '-', $ridingFormat);
            }
        } elseif ($rental) {
            $contextQuery['rental-id'] = $rental->rental_id;
        } elseif ($service === InquiryService::Tours && is_string($legacy)) {
            $titles = json_decode(file_get_contents(resource_path('views/site/generated/tour-titles.json')), true, flags: JSON_THROW_ON_ERROR);
            $title = $titles[$legacy][$locale] ?? null;
            if ($title && isset($titles[$legacy][$alternate->value])) {
                $contextQuery['tour'] = $legacy;
            }
        }

        return [
            'inquiryService' => $service->value,
            'tourTitle' => $title,
            'tourEstimate' => $tour?->tour
                ? app(PriceFormatter::class)->tourGroupEstimate($tour->tour, $language)
                : null,
            'tourStart' => $tour?->start_location,
            'tourEnd' => $tour?->end_location,
            'tourFormats' => array_keys(array_filter([
                'easy_rider' => $tour === null || $tour->tour?->easy_rider,
                'self_riding' => $tour === null || $tour->tour?->self_riding,
            ])),
            'lessonTitle' => $service === InquiryService::Lessons
                ? app(PublicLessons::class)->published()?->translation($language)?->title
                : null,
            'ridingFormat' => $ridingFormat,
            'bookingDefaults' => $bookingDefaults,
            'catalogTourId' => $tour?->tour_id,
            'rentalTitle' => $rentalTitle,
            'selectedRental' => $rental?->rental,
            'catalogRentalId' => $rental?->rental_id,
            'alternateContactUrl' => route('site.page', [
                'locale' => $alternate->value,
                'page' => $alternate->contactPage(),
                ...$contextQuery,
            ], absolute: false),
        ];
    }

    private function tourBookingDefaults(Request $request): array
    {
        $valid = array_filter(Validator::make($request->only(['start_date', 'party_size']), [
            'start_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'party_size' => ['nullable', 'integer', 'min:1', 'max:20'],
        ])->valid());
        if (isset($valid['party_size'])) {
            $valid['party_size'] = (int) $valid['party_size'];
        }

        return $valid;
    }

    private function rentalCatalog(Request $request, Locale $language, PublicRentals $rentals): ?Response
    {
        $filters = $rentals->filters($request->query());
        $selected = [];
        foreach (['bike_a', 'bike_b'] as $key) {
            $value = $request->query($key);
            $id = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
            if ($id !== false) {
                $selected[$key] = $id;
            }
        }
        $compared = $rentals->compare($language, array_values(array_unique($selected)));
        $options = $rentals->comparisonOptions($language);
        $results = $rentals->catalog($language, $filters);
        if ($results->total() === 0 && $filters === []) {
            return null;
        }
        $alternate = $language->alternate();
        $seoHead = app(SeoHead::class);
        $title = __('rentals.title');
        $description = __('rentals.intro');
        $seo = $seoHead->build([
            'locale' => $language,
            'title' => $title,
            'description' => __('rentals.meta_description'),
            'canonicalPath' => PublicRentals::indexUrl($language),
            'alternates' => [
                Locale::English->value => PublicRentals::indexUrl(Locale::English),
                Locale::Vietnamese->value => PublicRentals::indexUrl(Locale::Vietnamese),
            ],
            'indexable' => $filters === [] && $selected === [],
            'page' => $results->currentPage(),
            'schemas' => [
                $seoHead->breadcrumbSchema([
                    ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($language)],
                    ['name' => $title, 'url' => PublicRentals::indexUrl($language)],
                ]),
            ],
        ]);

        $response = response()->view('site.rental-catalog', [
            'currentSection' => 'rentals',
            'language' => $language,
            'pageTitle' => $title,
            'pageDescription' => $description,
            'seo' => $seo,
            'alternateUrl' => PublicRentals::indexUrl($alternate).(($filters || $selected) ? '?'.http_build_query($filters + $selected) : ''),
            'results' => $results->withPath(PublicRentals::indexUrl($language))->appends($filters + $selected),
            'filters' => $filters,
            'selected' => $selected,
            'compared' => $compared,
            'comparisonOptions' => $options,
        ])->header('Cache-Control', 'public, no-cache');

        return SeoHead::applyRobotsHeader($response, $seo['indexable']);
    }

    private function articleCatalog(Request $request, Locale $language, PublicArticles $articles, ?ArticleCategoryTranslation $category = null): ?Response
    {
        $filters = $articles->filters($request->query());
        if ($category) {
            unset($filters['category']);
        }
        $results = $articles->catalog($language, $filters, $category);
        if (! $category && $filters === [] && $results->total() === 0) {
            return null;
        }
        $alternate = $language->alternate();
        $alternateCategory = $category?->category->translations->firstWhere('locale', '===', $alternate);
        $catalogUrl = $category ? PublicArticles::categoryUrl($language, $category->slug) : PublicArticles::indexUrl($language);
        $alternateUrl = $alternateCategory ? PublicArticles::categoryUrl($alternate, $alternateCategory->slug) : PublicArticles::indexUrl($alternate);
        $title = $category?->meta_title ?: ($category?->name ?? __('articles.title'));
        $description = $category?->meta_description ?: ($category?->description ?: __('articles.intro'));
        $indexable = $filters === [];

        $alternates = [];
        if ($indexable && (! $category || $alternateCategory)) {
            $alternates[$language->value] = $catalogUrl;
            $alternates[$alternate->value] = $alternateUrl;
        }

        $seoHead = app(SeoHead::class);
        $breadcrumbs = [
            ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($language)],
            ['name' => __('articles.title'), 'url' => PublicArticles::indexUrl($language)],
        ];
        if ($category) {
            $breadcrumbs[] = ['name' => $category->name, 'url' => $catalogUrl];
        }

        $seo = $seoHead->build([
            'locale' => $language,
            'title' => $title,
            'description' => $category && ! $category->meta_description && ! $category->description
                ? __('articles.category_meta', ['category' => $category->name])
                : $description,
            'canonicalPath' => $catalogUrl,
            'alternates' => $alternates,
            'indexable' => $indexable,
            'page' => $results->currentPage(),
            'schemas' => [$seoHead->breadcrumbSchema($breadcrumbs)],
        ]);

        $response = response()->view('site.article-catalog', [
            'currentSection' => 'blog',
            'language' => $language,
            'pageTitle' => $title,
            'pageDescription' => $description,
            'seo' => $seo,
            'alternateUrl' => $alternateUrl,
            'indexUrl' => PublicArticles::indexUrl($language),
            'catalogUrl' => $catalogUrl,
            'category' => $category,
            'filters' => $filters,
            'categories' => $articles->categories($language),
            'results' => $results->withPath($catalogUrl),
        ])->header('Cache-Control', $filters === [] ? 'public, no-cache' : 'private, no-store');

        return SeoHead::applyRobotsHeader($response, $indexable);
    }

    private function catalog(Request $request, Locale $language, PublicTours $tours, ?TourCategoryTranslation $category = null): ?Response
    {
        $filters = $tours->filters($request->query());
        if ($category) {
            unset($filters['category']);
        }
        if ($request->query('filter_count') === '1') {
            $count = $tours->catalogCount($language, $filters, $category);

            return response()->json(['count' => $count, 'label' => trans_choice('tours.apply_count', $count)])
                ->header('Cache-Control', 'private, no-store')
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }
        $results = $tours->catalog($language, $filters, $category);
        if (! $category && $filters === [] && $results->total() === 0) {
            return null;
        }
        $alternate = $language->alternate();
        $alternateCategory = $category?->category->translations->firstWhere('locale', '===', $alternate);
        $catalogUrl = $category ? PublicTours::categoryUrl($language, $category->slug) : PublicTours::indexUrl($language);
        $alternateUrl = $alternateCategory ? PublicTours::categoryUrl($alternate, $alternateCategory->slug) : PublicTours::indexUrl($alternate);
        $title = $category?->name ?? __('tours.title');
        $description = $category?->description ?: __('tours.intro');
        $indexable = $filters === [];

        $alternates = [];
        if ($indexable && (! $category || $alternateCategory)) {
            $alternates[$language->value] = $catalogUrl;
            $alternates[$alternate->value] = $alternateUrl;
        }

        $seoHead = app(SeoHead::class);
        $breadcrumbs = [
            ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($language)],
            ['name' => __('tours.title'), 'url' => PublicTours::indexUrl($language)],
        ];
        if ($category) {
            $breadcrumbs[] = ['name' => $category->name, 'url' => $catalogUrl];
        }

        $seo = $seoHead->build([
            'locale' => $language,
            'title' => $category?->meta_title ?: ($category?->name ?? __('tours.meta_title')),
            'description' => $category
                ? ($category->meta_description ?: $category->description ?: __('tours.category_meta', ['category' => $category->name]))
                : __('tours.meta_description'),
            'canonicalPath' => $catalogUrl,
            'alternates' => $alternates,
            'indexable' => $indexable,
            'page' => $results->currentPage(),
            'schemas' => [$seoHead->breadcrumbSchema($breadcrumbs)],
        ]);

        $response = response()->view('site.tour-catalog', [
            'currentSection' => 'tours',
            'language' => $language,
            'pageTitle' => $title,
            'pageDescription' => $description,
            'seo' => $seo,
            'alternateUrl' => $alternateUrl,
            'indexUrl' => PublicTours::indexUrl($language),
            'catalogUrl' => $catalogUrl,
            'category' => $category,
            'filters' => $filters,
            'results' => $results->withPath($catalogUrl),
            'destinationLinks' => app(PublicArticles::class)->destinationLinksByTour($language),
            ...$tours->choices($language),
        ])->header('Cache-Control', $filters === [] ? 'public, no-cache' : 'private, no-store');

        return SeoHead::applyRobotsHeader($response, $indexable);
    }

    public function credits(): Response
    {
        return response()->view('site.generated.credits')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
