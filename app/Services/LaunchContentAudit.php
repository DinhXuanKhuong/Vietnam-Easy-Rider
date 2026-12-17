<?php

namespace App\Services;

use App\Enums\Locale;
use App\Enums\PageKey;
use App\Enums\PublishStatus;
use App\Models\Article;
use App\Models\Faq;
use App\Models\LessonService;
use App\Models\Media;
use App\Models\Page;
use App\Models\Rental;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\Tour;
use Illuminate\Support\Facades\Storage;

class LaunchContentAudit
{
    /** @var list<string> */
    private const FORBIDDEN_PATTERNS = [
        '(fixture)',
        'fixture consent',
        'local fixture data',
        'dữ liệu mẫu local',
        'not for production',
        'không dùng cho production',
        'lorem ipsum',
        '@example.com',
        '.test',
    ];

    /**
     * @return array{
     *   blocking: list<string>,
     *   seo_warnings: list<string>,
     *   pending_owner: list<string>,
     *   counts: array<string, int>,
     *   passed: bool,
     *   strict_passed: bool
     * }
     */
    public function run(): array
    {
        $blocking = [];
        $seoWarnings = [];
        $pendingOwner = [];

        $this->checkFixtureLeaks($blocking);
        $this->checkSettings($blocking, $pendingOwner);
        $counts = $this->checkPublishedContentAndSeo($blocking, $seoWarnings, $pendingOwner);

        return [
            'blocking' => array_values(array_unique($blocking)),
            'seo_warnings' => array_values(array_unique($seoWarnings)),
            'pending_owner' => array_values(array_unique($pendingOwner)),
            'counts' => $counts,
            'passed' => $blocking === [],
            'strict_passed' => $blocking === [] && $seoWarnings === [] && $pendingOwner === [],
        ];
    }

    /** @param list<string> $blocking */
    private function checkFixtureLeaks(array &$blocking): void
    {
        foreach (SiteSetting::query()->get() as $setting) {
            $json = json_encode($setting->value, JSON_UNESCAPED_UNICODE) ?: '';
            if ($match = $this->findForbiddenPattern($json)) {
                $blocking[] = "Fixture/placeholder marker '{$match}' found in site_settings[{$setting->key}].";
            }
        }

        foreach (Review::query()->with('translations')->get() as $review) {
            $haystack = implode(' ', array_filter([
                $review->display_name,
                $review->source_label,
                $review->source_url,
                $review->consent_reference,
                ...$review->translations->pluck('quote')->all(),
            ]));
            if ($match = $this->findForbiddenPattern($haystack)) {
                $blocking[] = "Fixture/placeholder marker '{$match}' found in review #{$review->id}.";
            }
        }

        foreach (Page::query()->with('translations')->get() as $page) {
            foreach ($page->translations as $translation) {
                $haystack = implode(' ', array_filter([
                    $translation->title,
                    $translation->summary,
                    $translation->body,
                    $translation->meta_title,
                    $translation->meta_description,
                ]));
                if ($match = $this->findForbiddenPattern($haystack)) {
                    $blocking[] = "Fixture/placeholder marker '{$match}' found in page '{$page->page_key->value}' ({$translation->locale->value}).";
                }
            }
        }

        foreach (Tour::query()->published()->with('translations')->get() as $tour) {
            foreach ($tour->translations as $translation) {
                $haystack = implode(' ', array_filter([
                    $translation->title,
                    $translation->excerpt,
                    $translation->body,
                    $translation->meta_title,
                    $translation->meta_description,
                ]));
                if ($match = $this->findForbiddenPattern($haystack)) {
                    $blocking[] = "Fixture/placeholder marker '{$match}' found in published tour #{$tour->id} ({$translation->locale->value}).";
                }
            }
        }

        foreach (Faq::query()->where('is_visible', true)->with('translations')->get() as $faq) {
            foreach ($faq->translations as $translation) {
                $haystack = $translation->question.' '.$translation->answer;
                if ($match = $this->findForbiddenPattern($haystack)) {
                    $blocking[] = "Fixture/placeholder marker '{$match}' found in visible FAQ #{$faq->id} ({$translation->locale->value}).";
                }
            }
        }
    }

    /**
     * @param  list<string>  $blocking
     * @param  list<string>  $pendingOwner
     */
    private function checkSettings(array &$blocking, array &$pendingOwner): void
    {
        $settings = app(SiteSettings::class)->all();

        if (blank($settings['brand']['site_name'] ?? null)) {
            $blocking[] = 'Brand site_name is missing in site_settings.';
        }
        if (blank($settings['contact']['phone'] ?? null)) {
            $blocking[] = 'Official contact phone is missing in site_settings.';
        }
        if (blank($settings['contact']['whatsapp_url'] ?? null) || blank($settings['contact']['zalo_url'] ?? null)) {
            $blocking[] = 'Official WhatsApp or Zalo URL is missing in site_settings.';
        }
        if (blank($settings['brand']['logo_media_id'] ?? null)) {
            $pendingOwner[] = 'Site logo media is not assigned in site_settings.brand.';
        }
        if (blank($settings['hero']['image_media_id'] ?? null) && ! is_file(public_path(PublicPages::HOME_HERO_IMAGE))) {
            $blocking[] = 'The homepage has neither an assigned hero image nor its bundled hero image.';
        }
        if (blank($settings['contact']['email'] ?? null)) {
            $pendingOwner[] = 'Official contact email is not configured in site_settings.contact (Owner input required).';
        }
    }

    /**
     * @param  list<string>  $blocking
     * @param  list<string>  $seoWarnings
     * @param  list<string>  $pendingOwner
     * @return array<string, int>
     */
    private function checkPublishedContentAndSeo(array &$blocking, array &$seoWarnings, array &$pendingOwner): array
    {
        $publishedTours = Tour::query()->published()->with(['translations', 'cover.translations'])->get();
        $draftToursCount = Tour::query()->where('status', PublishStatus::Draft->value)->count();
        foreach ($publishedTours as $tour) {
            $this->checkBilingualAndSeo(
                label: "Tour #{$tour->id}",
                translations: $tour->translations,
                blocking: $blocking,
                seoWarnings: $seoWarnings,
            );
            $this->checkMedia($tour->cover, "Tour #{$tour->id} cover", $blocking);
        }

        $publishedRentals = Rental::query()->published()->with(['translations', 'cover.translations'])->get();
        $draftRentalsCount = Rental::query()->where('status', PublishStatus::Draft->value)->count();
        foreach ($publishedRentals as $rental) {
            $this->checkBilingualAndSeo(
                label: "Rental #{$rental->id}",
                translations: $rental->translations,
                blocking: $blocking,
                seoWarnings: $seoWarnings,
            );
            $this->checkMedia($rental->cover, "Rental #{$rental->id} cover", $blocking);
        }

        $publishedLessons = LessonService::query()->published()->with(['translations', 'cover.translations'])->get();
        foreach ($publishedLessons as $lesson) {
            $this->checkBilingualAndSeo(
                label: "LessonService #{$lesson->id}",
                translations: $lesson->translations,
                blocking: $blocking,
                seoWarnings: $seoWarnings,
            );
            $this->checkMedia($lesson->cover, "LessonService #{$lesson->id} cover", $blocking);
        }

        $publishedArticles = Article::query()->published()->with(['translations', 'cover.translations'])->get();
        $draftArticlesCount = Article::query()->where('status', PublishStatus::Draft->value)->count();
        foreach ($publishedArticles as $article) {
            $this->checkBilingualAndSeo(
                label: "Article #{$article->id}",
                translations: $article->translations,
                blocking: $blocking,
                seoWarnings: $seoWarnings,
            );
            $this->checkMedia($article->cover, "Article #{$article->id} cover", $blocking);
        }

        $publishedPages = Page::query()->published()->with('translations')->get();
        $publishedPageKeys = $publishedPages->map(fn (Page $page): string => $page->page_key->value)->all();
        foreach ($publishedPages as $page) {
            $this->checkBilingualAndSeo(
                label: "Page '{$page->page_key->value}'",
                translations: $page->translations,
                blocking: $blocking,
                seoWarnings: $seoWarnings,
            );
        }

        foreach ([PageKey::Home->value, PageKey::About->value, PageKey::Contact->value] as $coreKey) {
            if (! in_array($coreKey, $publishedPageKeys, true)) {
                $blocking[] = "Core page '{$coreKey}' is not published.";
            }
        }
        foreach ([PageKey::Terms->value, PageKey::Privacy->value] as $legalKey) {
            if (! in_array($legalKey, $publishedPageKeys, true)) {
                $pendingOwner[] = "Legal page '{$legalKey}' is still draft (Owner wording approval & publish required).";
            }
        }

        $visibleFaqs = Faq::query()->where('is_visible', true)->with('translations')->get();
        foreach ($visibleFaqs as $faq) {
            foreach (Locale::cases() as $locale) {
                $t = $faq->translations->firstWhere('locale', '===', $locale);
                if (! $t || blank($t->question) || blank($t->answer)) {
                    $blocking[] = "Visible FAQ #{$faq->id} is missing {$locale->value} translation.";
                }
            }
        }

        $visibleReviews = Review::query()->where('is_visible', true)->with('translations')->get();
        $verifiedReviewsCount = 0;
        foreach ($visibleReviews as $review) {
            $hasSource = filled($review->source_url) || filled($review->consent_reference);
            if (! $hasSource) {
                $blocking[] = "Visible review #{$review->id} has neither source_url nor consent_reference.";
            } else {
                $verifiedReviewsCount++;
            }
        }

        // Launch targets per v2.0 spec §9.3
        if ($publishedTours->count() < 1) {
            $blocking[] = 'At least 1 Owner-approved tour must be published.';
        } elseif ($publishedTours->count() < 3) {
            $pendingOwner[] = "Published tours: {$publishedTours->count()}/3 target ({$draftToursCount} draft tours ready for Owner price confirmation & publish).";
        }

        if ($publishedRentals->count() < 2) {
            $pendingOwner[] = "Published rentals: {$publishedRentals->count()}/2 target ({$draftRentalsCount} draft rentals ready for Owner daily-rate confirmation & publish).";
        }

        if ($publishedLessons->count() < 1) {
            $pendingOwner[] = 'Riding Lessons service is still draft (Owner session rate confirmation & publish required).';
        }

        if ($verifiedReviewsCount < 1) {
            $pendingOwner[] = 'Verified customer reviews: 0 visible (Owner must add real reviews with source_url or consent_reference).';
        }

        return [
            'published_tours' => $publishedTours->count(),
            'draft_tours' => $draftToursCount,
            'published_rentals' => $publishedRentals->count(),
            'draft_rentals' => $draftRentalsCount,
            'published_lessons' => $publishedLessons->count(),
            'published_pages' => $publishedPages->count(),
            'published_articles' => $publishedArticles->count(),
            'draft_articles' => $draftArticlesCount,
            'visible_faqs' => $visibleFaqs->count(),
            'verified_reviews' => $verifiedReviewsCount,
        ];
    }

    /**
     * @param  iterable<int, mixed>  $translations
     * @param  list<string>  $blocking
     * @param  list<string>  $seoWarnings
     */
    private function checkBilingualAndSeo(string $label, iterable $translations, array &$blocking, array &$seoWarnings): void
    {
        $byLocale = [];
        foreach ($translations as $translation) {
            $byLocale[$translation->locale->value] = $translation;
        }

        foreach (Locale::cases() as $locale) {
            $t = $byLocale[$locale->value] ?? null;
            if ($t === null || blank($t->title)) {
                $blocking[] = "{$label} is missing {$locale->value} title/translation.";

                continue;
            }

            $metaTitle = trim((string) ($t->meta_title ?? ''));
            $metaDesc = trim((string) ($t->meta_description ?? ''));

            if ($metaTitle === '') {
                $seoWarnings[] = "{$label} ({$locale->value}) is missing meta_title.";
            } elseif (mb_strlen($metaTitle) > 65) {
                $seoWarnings[] = "{$label} ({$locale->value}) meta_title exceeds 65 chars (".mb_strlen($metaTitle).').';
            }

            if ($metaDesc === '') {
                $seoWarnings[] = "{$label} ({$locale->value}) is missing meta_description.";
            } elseif (mb_strlen($metaDesc) > 165) {
                $seoWarnings[] = "{$label} ({$locale->value}) meta_description exceeds 165 chars (".mb_strlen($metaDesc).').';
            }
        }
    }

    /** @param list<string> $blocking */
    private function checkMedia(?Media $media, string $label, array &$blocking): void
    {
        if (! $media instanceof Media) {
            $blocking[] = "{$label} is missing.";

            return;
        }

        $disk = Storage::disk($media->disk);
        if (! is_array($media->variants) || $media->variants === []) {
            $blocking[] = "{$label} (media #{$media->id}) has no generated WebP variants.";
        } else {
            foreach (array_keys($media->variants) as $size) {
                if (! $disk->exists($media->path.'/'.$size.'.webp')) {
                    $blocking[] = "{$label} (media #{$media->id}) is missing variant {$size}.webp.";
                    break;
                }
            }
        }

        foreach (Locale::cases() as $locale) {
            if (blank($media->altText($locale))) {
                $blocking[] = "{$label} (media #{$media->id}) is missing {$locale->value} alt text.";
            }
        }
    }

    private function findForbiddenPattern(string $text): ?string
    {
        $lower = mb_strtolower($text);
        foreach (self::FORBIDDEN_PATTERNS as $pattern) {
            if (str_contains($lower, $pattern)) {
                return $pattern;
            }
        }

        return null;
    }
}
