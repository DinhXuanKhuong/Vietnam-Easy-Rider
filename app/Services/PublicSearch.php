<?php

namespace App\Services;

use App\Enums\Locale;
use App\Models\ArticleTranslation;
use App\Models\FaqTranslation;
use App\Models\LessonServiceTranslation;
use App\Models\PageTranslation;
use App\Models\RentalTranslation;
use App\Models\TourTranslation;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class PublicSearch
{
    public const MAX_QUERY_LENGTH = 100;

    /** @var list<string> */
    public const ALLOWED_TYPES = [
        'all',
        'tours',
        'rentals',
        'lessons',
        'articles',
        'pages',
        'faqs',
    ];

    public function normalizeQuery(mixed $raw): string
    {
        if (! is_string($raw)) {
            return '';
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        return mb_substr($trimmed, 0, self::MAX_QUERY_LENGTH);
    }

    public function normalizeType(mixed $raw): string
    {
        if (! is_string($raw) || ! in_array($raw, self::ALLOWED_TYPES, true)) {
            return 'all';
        }

        return $raw;
    }

    /** @return array{groups: array<string, list<array{title: string, excerpt: string, url: string, badge: string}>>, total: int} */
    public function search(Locale $locale, string $query, string $type = 'all'): array
    {
        $groups = [
            'tours' => [],
            'rentals' => [],
            'lessons' => [],
            'articles' => [],
            'pages' => [],
            'faqs' => [],
        ];

        $terms = SearchText::terms($query);
        if ($terms['exact'] === []) {
            return ['groups' => $groups, 'total' => 0];
        }

        if ($type === 'all' || $type === 'tours') {
            $groups['tours'] = $this->searchTours($locale, $terms);
        }
        if ($type === 'all' || $type === 'rentals') {
            $groups['rentals'] = $this->searchRentals($locale, $terms);
        }
        if ($type === 'all' || $type === 'lessons') {
            $groups['lessons'] = $this->searchLessons($locale, $terms);
        }
        if ($type === 'all' || $type === 'articles') {
            $groups['articles'] = $this->searchArticles($locale, $terms);
        }
        if ($type === 'all' || $type === 'pages') {
            $groups['pages'] = $this->searchPages($locale, $terms);
        }
        if ($type === 'all' || $type === 'faqs') {
            $groups['faqs'] = $this->searchFaqs($locale, $terms);
        }

        $total = array_sum(array_map('count', $groups));

        return ['groups' => $groups, 'total' => $total];
    }

    /** @return list<array{title: string, excerpt: string, url: string, badge: string}> */
    public function suggestions(Locale $locale): array
    {
        return [
            ...$this->searchTours($locale, null, 2),
            ...$this->searchRentals($locale, null, 2),
        ];
    }

    /** @return list<array{title: string, excerpt: string, url: string, badge: string}> */
    private function searchTours(Locale $locale, ?array $terms, int $limit = 12): array
    {
        return TourTranslation::query()->select('tour_translations.*')
            ->join('tours', 'tours.id', '=', 'tour_translations.tour_id')
            ->where('tour_translations.locale', $locale->value)
            ->whereHas('tour', fn (Builder $tour) => $tour->published())
            ->when($terms !== null, fn (Builder $query) => SearchText::filter($query, $terms))
            ->orderByDesc('tours.is_featured')
            ->orderBy('tours.id')
            ->limit($limit)
            ->get()
            ->map(fn (TourTranslation $item): array => [
                'title' => $item->title,
                'excerpt' => Str::limit(trim(strip_tags((string) ($item->excerpt ?: $item->body))), 160),
                'url' => PublicTours::url($locale, $item->slug),
                'badge' => __('site.search.types.tours'),
            ])
            ->all();
    }

    /** @return list<array{title: string, excerpt: string, url: string, badge: string}> */
    private function searchRentals(Locale $locale, ?array $terms, int $limit = 12): array
    {
        return RentalTranslation::query()->select('rental_translations.*')
            ->join('rentals', 'rentals.id', '=', 'rental_translations.rental_id')
            ->where('rental_translations.locale', $locale->value)
            ->whereHas('rental', fn (Builder $rental) => $rental->published())
            ->when($terms !== null, fn (Builder $query) => SearchText::filter($query, $terms))
            ->orderByDesc('rentals.published_at')
            ->orderBy('rentals.id')
            ->limit($limit)
            ->get()
            ->map(fn (RentalTranslation $item): array => [
                'title' => $item->title,
                'excerpt' => Str::limit(trim(strip_tags((string) ($item->excerpt ?: $item->body))), 160),
                'url' => PublicRentals::url($locale, $item->slug),
                'badge' => __('site.search.types.rentals'),
            ])
            ->all();
    }

    /** @return list<array{title: string, excerpt: string, url: string, badge: string}> */
    private function searchLessons(Locale $locale, array $terms): array
    {
        return LessonServiceTranslation::query()->select('lesson_service_translations.*')
            ->join('lesson_services', 'lesson_services.id', '=', 'lesson_service_translations.lesson_service_id')
            ->where('lesson_service_translations.locale', $locale->value)
            ->whereHas('lessonService', fn (Builder $lesson) => $lesson->published())
            ->tap(fn (Builder $query) => SearchText::filter($query, $terms))
            ->orderBy('lesson_services.id')
            ->limit(5)
            ->get()
            ->map(fn (LessonServiceTranslation $item): array => [
                'title' => $item->title,
                'excerpt' => Str::limit(trim(strip_tags((string) $item->body)), 160),
                'url' => PublicLessons::url($locale),
                'badge' => __('site.search.types.lessons'),
            ])
            ->all();
    }

    /** @return list<array{title: string, excerpt: string, url: string, badge: string}> */
    private function searchArticles(Locale $locale, array $terms): array
    {
        return ArticleTranslation::query()->select('article_translations.*')
            ->join('articles', 'articles.id', '=', 'article_translations.article_id')
            ->where('article_translations.locale', $locale->value)
            ->whereHas('article', fn (Builder $article) => $article->published())
            ->tap(fn (Builder $query) => SearchText::filter($query, $terms))
            ->orderByDesc('articles.is_featured')
            ->orderByDesc('articles.published_at')
            ->orderBy('articles.id')
            ->limit(12)
            ->get()
            ->map(fn (ArticleTranslation $item): array => [
                'title' => $item->title,
                'excerpt' => Str::limit(trim(strip_tags((string) ($item->excerpt ?: $item->body))), 160),
                'url' => PublicArticles::url($locale, $item->slug),
                'badge' => __('site.search.types.articles'),
            ])
            ->all();
    }

    /** @return list<array{title: string, excerpt: string, url: string, badge: string}> */
    private function searchPages(Locale $locale, array $terms): array
    {
        return PageTranslation::query()->select('page_translations.*')
            ->join('pages', 'pages.id', '=', 'page_translations.page_id')
            ->where('page_translations.locale', $locale->value)
            ->whereHas('page', fn (Builder $page) => $page->published())
            ->tap(fn (Builder $query) => SearchText::filter($query, $terms))
            ->with('page')
            ->orderBy('pages.id')
            ->limit(10)
            ->get()
            ->map(fn (PageTranslation $item): array => [
                'title' => $item->title,
                'excerpt' => Str::limit(trim(strip_tags((string) ($item->summary ?: $item->body))), 160),
                'url' => PublicPages::pageUrl($locale, $item->page->page_key),
                'badge' => __('site.search.types.pages'),
            ])
            ->all();
    }

    /** @return list<array{title: string, excerpt: string, url: string, badge: string}> */
    private function searchFaqs(Locale $locale, array $terms): array
    {
        return FaqTranslation::query()->select('faq_translations.*')
            ->join('faqs', 'faqs.id', '=', 'faq_translations.faq_id')
            ->where('faq_translations.locale', $locale->value)
            ->where('faqs.is_visible', true)
            ->withAvailableTour()
            ->tap(fn (Builder $query) => SearchText::filter($query, $terms))
            ->with('faq')
            ->orderBy('faqs.sort_order')
            ->orderBy('faqs.id')
            ->limit(12)
            ->get()
            ->map(fn (FaqTranslation $item): array => [
                'title' => $item->question,
                'excerpt' => Str::limit(trim(strip_tags($item->answer)), 160),
                'url' => PublicPages::faqUrl($locale, $item->faq->group),
                'badge' => __('site.search.types.faqs'),
            ])
            ->all();
    }
}
