<?php

namespace App\Http\Controllers;

use App\Enums\FaqGroup;
use App\Enums\Locale;
use App\Models\Tour;
use App\Models\TourPublicSlug;
use App\Services\PublicArticles;
use App\Services\PublicPages;
use App\Services\PublicTours;
use App\Support\PriceFormatter;
use App\Support\SeoHead;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class TourPageController
{
    public function preview(Tour $tour, Locale $locale): Response
    {
        Gate::authorize('view', $tour);

        return $this->render($tour, $locale, preview: true);
    }

    public function show(Locale $locale, string $slug, array $bookingDefaults = []): ?Response
    {
        $match = TourPublicSlug::query()->where('locale', $locale->value)->where('slug', $slug)->first();
        if (! $match) {
            return null;
        }

        $tour = $match->tour()->published()->with('translations')->firstOrFail();
        $canonical = $tour->translation($locale);
        abort_unless($canonical, 404);

        if ($canonical->slug !== $slug) {
            return redirect(PublicTours::url($locale, $canonical->slug).($bookingDefaults ? '?'.http_build_query($bookingDefaults) : ''), 301)
                ->header('Cache-Control', 'no-store');
        }

        return $this->render($tour, $locale, preview: false, bookingDefaults: $bookingDefaults);
    }

    private function render(Tour $tour, Locale $locale, bool $preview, array $bookingDefaults = []): Response
    {
        $tour->loadMissing(['translations', 'cover.translations', 'gallery.translations', 'days.translations', 'days.media.translations', 'stops.translations']);
        $translation = $tour->translation($locale);
        $alternate = $locale->alternate();
        $alternateTranslation = $tour->translation($alternate);

        $seoHead = app(SeoHead::class);
        $pageTitle = $translation?->meta_title ?: ($translation?->title ?? __('tours.untitled', locale: $locale->value));
        $pageDescription = $translation?->meta_description ?: ($translation?->excerpt ?? '');
        $ogImage = $preview ? null : $seoHead->mediaAbsoluteUrl($tour->cover, 'media.tours.show');

        $alternates = [];
        if (! $preview && $translation && $alternateTranslation) {
            $alternates[$locale->value] = PublicTours::url($locale, $translation->slug);
            $alternates[$alternate->value] = PublicTours::url($alternate, $alternateTranslation->slug);
        }

        $schemas = [];
        if (! $preview && $translation) {
            $schemas[] = $seoHead->breadcrumbSchema([
                ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($locale)],
                ['name' => __('site.nav.tours', [], $locale->value), 'url' => PublicTours::indexUrl($locale)],
                ['name' => $translation->title, 'url' => PublicTours::url($locale, $translation->slug)],
            ]);
            $schemas[] = $seoHead->tourSchema($tour, $translation, $locale, $ogImage);
        }

        $seo = $seoHead->build([
            'locale' => $locale,
            'title' => $pageTitle,
            'description' => $pageDescription,
            'canonicalPath' => (! $preview && $translation) ? PublicTours::url($locale, $translation->slug) : null,
            'alternates' => $alternates,
            'indexable' => ! $preview,
            'preview' => $preview,
            'ogImage' => $ogImage,
            'schemas' => $schemas,
        ]);

        $response = response()->view('site.tour-detail', [
            'currentSection' => 'tours',
            'tour' => $tour,
            'language' => $locale,
            'translation' => $translation,
            'bookingDefaults' => $bookingDefaults,
            'tourEstimate' => $preview ? null : app(PriceFormatter::class)->tourGroupEstimate($tour, $locale),
            'preview' => $preview,
            'pageTitle' => $translation?->title ?? __('tours.untitled', locale: $locale->value),
            'pageDescription' => $pageDescription,
            'seo' => $seo,
            'alternateUrl' => $preview
                ? URL::temporarySignedRoute('filament.admin.tours.preview', now()->addMinutes(30), ['tour' => $tour, 'locale' => $alternate->value])
                : ($alternateTranslation
                    ? PublicTours::url($alternate, $alternateTranslation->slug).($bookingDefaults ? '?'.http_build_query($bookingDefaults) : '')
                    : PublicTours::indexUrl($alternate)),
            'tourReviews' => $preview ? collect() : app(PublicPages::class)->tourReviews($locale, $tour->id),
            'relatedFaqs' => $preview ? collect() : app(PublicPages::class)->faqs($locale)
                ->filter(fn ($item) => $item->faq->tour_id === $tour->id
                    || ($item->faq->tour_id === null && $item->faq->group === FaqGroup::Booking))
                ->sortByDesc(fn ($item) => $item->faq->tour_id === $tour->id)->take(4),
            'related' => $preview ? collect() : app(PublicTours::class)->related($tour, $locale),
            'destinationLinks' => $preview ? collect() : app(PublicArticles::class)->destinationLinksByTour($locale),
        ])->header('Cache-Control', $preview ? 'private, no-store' : 'public, no-cache');

        return SeoHead::applyRobotsHeader($response, ! $preview);
    }
}
