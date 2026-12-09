<?php

namespace App\Services;

use App\Actions\ManageRedirect;
use App\Enums\Locale;
use App\Enums\PageKey;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Faq;
use App\Models\LessonService;
use App\Models\Page;
use App\Models\Rental;
use App\Models\Review;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Support\SeoHead;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SitemapGenerator
{
    public const CACHE_KEY = 'seo.sitemap.xml';

    public function __construct(private readonly RedirectResolver $redirects) {}

    public function xml(): string
    {
        $ttl = (int) config('seo.sitemap_cache_ttl', 30);

        try {
            return Cache::remember(self::CACHE_KEY, $ttl, fn (): string => $this->buildXml());
        } catch (Throwable $error) {
            report($error);

            return $this->buildXml();
        }
    }

    public function invalidate(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable $error) {
            report($error);
        }
    }

    private function buildXml(): string
    {
        $excluded = array_flip($this->redirects->activeOldPaths());
        $entries = [];

        $addPair = function (string $enPath, string $viPath, ?CarbonInterface $lastmod = null) use (&$entries, $excluded): void {
            $enKey = ManageRedirect::normalizeOldPath($enPath);
            $viKey = ManageRedirect::normalizeOldPath($viPath);
            if (($enKey !== null && isset($excluded[$enKey])) || ($viKey !== null && isset($excluded[$viKey]))) {
                return;
            }

            $enAbs = SeoHead::absoluteUrl($enPath);
            $viAbs = SeoHead::absoluteUrl($viPath);
            $lastmodStr = $lastmod?->toAtomString();

            $entries[] = [
                'loc' => $enAbs,
                'lastmod' => $lastmodStr,
                'en' => $enAbs,
                'vi' => $viAbs,
            ];
            $entries[] = [
                'loc' => $viAbs,
                'lastmod' => $lastmodStr,
                'en' => $enAbs,
                'vi' => $viAbs,
            ];
        };

        // 1. Bilingual Home pages.
        $homePage = Page::query()->published()->where('page_key', PageKey::Home->value)->first();
        $addPair(PublicPages::homeUrl(Locale::English), PublicPages::homeUrl(Locale::Vietnamese), $homePage?->updated_at);

        // 2. Published static pages (About, Contact, Terms, Privacy).
        $pages = Page::query()
            ->published()
            ->whereIn('page_key', [
                PageKey::About->value,
                PageKey::Contact->value,
                PageKey::Terms->value,
                PageKey::Privacy->value,
            ])
            ->with('translations')
            ->get();

        foreach ($pages as $page) {
            if ($page->translation(Locale::English) && $page->translation(Locale::Vietnamese)) {
                $addPair(
                    PublicPages::pageUrl(Locale::English, $page->page_key),
                    PublicPages::pageUrl(Locale::Vietnamese, $page->page_key),
                    $page->updated_at,
                );
            }
        }

        // 3. Published Tours, Tour index, and Tour categories with published tours.
        $tours = Tour::query()->published()->with('translations')->orderBy('id')->get();
        if ($tours->isNotEmpty()) {
            $addPair(
                PublicTours::indexUrl(Locale::English),
                PublicTours::indexUrl(Locale::Vietnamese),
                $tours->max('updated_at'),
            );

            $tourCategories = TourCategory::query()
                ->whereHas('tours', fn ($q) => $q->published())
                ->with('translations')
                ->orderBy('id')
                ->get();
            foreach ($tourCategories as $category) {
                $en = $category->translations->firstWhere('locale', '===', Locale::English);
                $vi = $category->translations->firstWhere('locale', '===', Locale::Vietnamese);
                if ($en && $vi) {
                    $addPair(
                        PublicTours::categoryUrl(Locale::English, $en->slug),
                        PublicTours::categoryUrl(Locale::Vietnamese, $vi->slug),
                        $category->updated_at,
                    );
                }
            }

            foreach ($tours as $tour) {
                $en = $tour->translation(Locale::English);
                $vi = $tour->translation(Locale::Vietnamese);
                if ($en && $vi) {
                    $addPair(
                        PublicTours::url(Locale::English, $en->slug),
                        PublicTours::url(Locale::Vietnamese, $vi->slug),
                        $tour->updated_at,
                    );
                }
            }
        }

        // 4. Published Rentals & Rental index.
        $rentals = Rental::query()->published()->with('translations')->orderBy('id')->get();
        if ($rentals->isNotEmpty()) {
            $addPair(
                PublicRentals::indexUrl(Locale::English),
                PublicRentals::indexUrl(Locale::Vietnamese),
                $rentals->max('updated_at'),
            );

            foreach ($rentals as $rental) {
                $en = $rental->translation(Locale::English);
                $vi = $rental->translation(Locale::Vietnamese);
                if ($en && $vi) {
                    $addPair(
                        PublicRentals::url(Locale::English, $en->slug),
                        PublicRentals::url(Locale::Vietnamese, $vi->slug),
                        $rental->updated_at,
                    );
                }
            }
        }

        // 5. Published Riding Lessons.
        $lesson = LessonService::query()->published()->with('translations')->first();
        if ($lesson && $lesson->translation(Locale::English) && $lesson->translation(Locale::Vietnamese)) {
            $addPair(
                PublicLessons::url(Locale::English),
                PublicLessons::url(Locale::Vietnamese),
                $lesson->updated_at,
            );
        }

        // 6. Published Articles, Blog index, and Article categories with published articles.
        $articles = Article::query()->published()->with('translations')->orderBy('id')->get();
        if ($articles->isNotEmpty()) {
            $addPair(
                PublicArticles::indexUrl(Locale::English),
                PublicArticles::indexUrl(Locale::Vietnamese),
                $articles->max('updated_at'),
            );

            $articleCategories = ArticleCategory::query()
                ->whereHas('articles', fn ($q) => $q->published())
                ->with('translations')
                ->orderBy('id')
                ->get();
            foreach ($articleCategories as $category) {
                $en = $category->translations->firstWhere('locale', '===', Locale::English);
                $vi = $category->translations->firstWhere('locale', '===', Locale::Vietnamese);
                if ($en && $vi) {
                    $addPair(
                        PublicArticles::categoryUrl(Locale::English, $en->slug),
                        PublicArticles::categoryUrl(Locale::Vietnamese, $vi->slug),
                        $category->updated_at,
                    );
                }
            }

            foreach ($articles as $article) {
                $en = $article->translation(Locale::English);
                $vi = $article->translation(Locale::Vietnamese);
                if ($en && $vi) {
                    $addPair(
                        PublicArticles::url(Locale::English, $en->slug),
                        PublicArticles::url(Locale::Vietnamese, $vi->slug),
                        $article->updated_at,
                    );
                }
            }
        }

        // 7. Reviews & FAQ index pages when visible items exist.
        $latestReview = Review::query()->visible()->latest('updated_at')->first();
        if ($latestReview) {
            $addPair(
                PublicPages::reviewsUrl(Locale::English),
                PublicPages::reviewsUrl(Locale::Vietnamese),
                $latestReview->updated_at,
            );
        }

        $latestFaq = Faq::query()->visible()->latest('updated_at')->first();
        if ($latestFaq) {
            $addPair(
                PublicPages::faqUrl(Locale::English),
                PublicPages::faqUrl(Locale::Vietnamese),
                $latestFaq->updated_at,
            );
        }

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">',
        ];

        foreach ($entries as $entry) {
            $loc = $this->escape($entry['loc']);
            $en = $this->escape($entry['en']);
            $vi = $this->escape($entry['vi']);

            $lines[] = '  <url>';
            $lines[] = "    <loc>{$loc}</loc>";
            if ($entry['lastmod'] !== null) {
                $lines[] = '    <lastmod>'.$this->escape($entry['lastmod']).'</lastmod>';
            }
            $lines[] = "    <xhtml:link rel=\"alternate\" hreflang=\"en\" href=\"{$en}\"/>";
            $lines[] = "    <xhtml:link rel=\"alternate\" hreflang=\"vi\" href=\"{$vi}\"/>";
            $lines[] = "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"{$en}\"/>";
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
