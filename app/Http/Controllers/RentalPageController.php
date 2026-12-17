<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
use App\Services\PublicPages;
use App\Services\PublicRentals;
use App\Support\PriceFormatter;
use App\Support\SeoHead;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class RentalPageController
{
    public function preview(Rental $rental, Locale $locale): Response
    {
        Gate::authorize('view', $rental);

        return $this->render($rental, $locale, preview: true);
    }

    public function show(Locale $locale, string $slug): ?Response
    {
        $match = RentalPublicSlug::query()->where('locale', $locale->value)->where('slug', $slug)->first();
        if (! $match) {
            return null;
        }

        $rental = $match->rental()->published()->with('translations')->firstOrFail();
        $canonical = $rental->translation($locale);
        abort_unless($canonical, 404);

        if ($canonical->slug !== $slug) {
            return redirect(PublicRentals::url($locale, $canonical->slug), 301)
                ->header('Cache-Control', 'no-store');
        }

        return $this->render($rental, $locale, preview: false);
    }

    private function render(Rental $rental, Locale $locale, bool $preview): Response
    {
        $rental->loadMissing(['translations', 'cover.translations', 'gallery.translations']);
        $translation = $rental->translation($locale);
        $alternate = $locale->alternate();
        $alternateTranslation = $rental->translation($alternate);

        $seoHead = app(SeoHead::class);
        $pageTitle = $translation?->meta_title ?: ($translation?->title ?? __('rentals.untitled', locale: $locale->value));
        $pageDescription = $translation?->meta_description ?: ($translation?->excerpt ?? '');
        $ogImage = $preview ? null : $seoHead->mediaAbsoluteUrl($rental->cover, 'media.rentals.show');

        $alternates = [];
        if (! $preview && $translation && $alternateTranslation) {
            $alternates[$locale->value] = PublicRentals::url($locale, $translation->slug);
            $alternates[$alternate->value] = PublicRentals::url($alternate, $alternateTranslation->slug);
        }

        $schemas = [];
        if (! $preview && $translation) {
            $path = PublicRentals::url($locale, $translation->slug);
            $schemas[] = $seoHead->breadcrumbSchema([
                ['name' => 'Vietnam Easy Rider', 'url' => PublicPages::homeUrl($locale)],
                ['name' => __('site.nav.rentals', [], $locale->value), 'url' => PublicRentals::indexUrl($locale)],
                ['name' => $translation->title, 'url' => $path],
            ]);
            $service = $seoHead->serviceSchema($translation->title, $pageDescription, $path, $locale, $rental->price_vnd, $ogImage, $rental->price_usd);
            if (app(PriceFormatter::class)->rentalPriceIsEstimated($rental, $locale)) {
                unset($service['offers']);
            }
            $schemas[] = $service;
        }

        $seo = $seoHead->build([
            'locale' => $locale,
            'title' => $pageTitle,
            'description' => $pageDescription,
            'canonicalPath' => (! $preview && $translation) ? PublicRentals::url($locale, $translation->slug) : null,
            'alternates' => $alternates,
            'indexable' => ! $preview,
            'preview' => $preview,
            'ogImage' => $ogImage,
            'schemas' => $schemas,
        ]);

        $response = response()->view('site.rental-detail', [
            'currentSection' => 'rentals',
            'rental' => $rental,
            'language' => $locale,
            'translation' => $translation,
            'preview' => $preview,
            'pageTitle' => $pageTitle,
            'pageDescription' => $pageDescription,
            'seo' => $seo,
            'alternateUrl' => $preview
                ? URL::temporarySignedRoute('filament.admin.rentals.preview', now()->addMinutes(30), ['rental' => $rental, 'locale' => $alternate->value])
                : ($alternateTranslation ? PublicRentals::url($alternate, $alternateTranslation->slug) : PublicRentals::indexUrl($alternate)),
        ])->header('Cache-Control', $preview ? 'private, no-store' : 'public, no-cache');

        return SeoHead::applyRobotsHeader($response, ! $preview);
    }
}
