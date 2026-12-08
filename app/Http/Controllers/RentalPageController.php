<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\Rental;
use App\Models\RentalPublicSlug;
use App\Services\PublicRentals;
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

        return response()->view('site.rental-detail', [
            'rental' => $rental,
            'language' => $locale,
            'translation' => $translation,
            'preview' => $preview,
            'pageTitle' => $translation?->meta_title ?: ($translation?->title ?? __('rentals.untitled', locale: $locale->value)),
            'pageDescription' => $translation?->meta_description ?: ($translation?->excerpt ?? ''),
            'alternateUrl' => $preview
                ? URL::temporarySignedRoute('filament.admin.rentals.preview', now()->addMinutes(30), ['rental' => $rental, 'locale' => $alternate->value])
                : ($alternateTranslation ? PublicRentals::url($alternate, $alternateTranslation->slug) : PublicRentals::indexUrl($alternate)),
        ])->header('Cache-Control', $preview ? 'private, no-store' : 'public, no-cache')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
