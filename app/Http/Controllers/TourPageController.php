<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\Tour;
use App\Models\TourPublicSlug;
use App\Services\PublicTours;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class TourPageController
{
    public function preview(Tour $tour, Locale $locale): Response
    {
        Gate::authorize('view', $tour);
        app()->setLocale($locale->value);

        return $this->render($tour, $locale, preview: true);
    }

    public function show(Locale $locale, string $slug): ?Response
    {
        $match = TourPublicSlug::query()->where('locale', $locale->value)->where('slug', $slug)->first();
        if (! $match) {
            return null;
        }

        $tour = $match->tour()->published()->with('translations')->firstOrFail();
        $canonical = $tour->translation($locale);
        abort_unless($canonical, 404);

        if ($canonical->slug !== $slug) {
            return redirect(PublicTours::url($locale, $canonical->slug), 301)
                ->header('Cache-Control', 'no-store');
        }

        return $this->render($tour, $locale, preview: false);
    }

    private function render(Tour $tour, Locale $locale, bool $preview): Response
    {
        $tour->loadMissing(['translations', 'cover.translations', 'gallery.translations', 'days.translations', 'days.media.translations', 'stops.translations']);
        $translation = $tour->translation($locale);
        $alternate = $locale === Locale::English ? Locale::Vietnamese : Locale::English;
        $alternateTranslation = $tour->translation($alternate);

        return response()->view('site.tour-detail', [
            'tour' => $tour,
            'language' => $locale,
            'translation' => $translation,
            'preview' => $preview,
            'pageTitle' => $translation?->title ?? __('tours.untitled', locale: $locale->value),
            'pageDescription' => $translation?->excerpt ?? '',
            'alternateUrl' => $preview
                ? URL::temporarySignedRoute('filament.admin.tours.preview', now()->addMinutes(30), ['tour' => $tour, 'locale' => $alternate->value])
                : ($alternateTranslation ? PublicTours::url($alternate, $alternateTranslation->slug) : PublicTours::indexUrl($alternate)),
            'related' => $preview ? collect() : app(PublicTours::class)->related($tour, $locale),
        ])->header('Cache-Control', $preview ? 'private, no-store' : 'public, no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
