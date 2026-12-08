<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\TourCategoryTranslation;
use App\Models\TourTranslation;
use App\Services\PublicTours;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SiteController
{
    public function __invoke(Request $request, TourPageController $tourPage, PublicTours $tours, string $locale, ?string $page = null): Response
    {
        App::setLocale($locale);

        $language = Locale::from($locale);
        $section = PublicTours::section($language);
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
            $managed = $tourPage->show($language, $segments[1]);
            if ($managed) {
                return $managed;
            }
        }

        $view = 'site.generated.'.$locale.'.'.str_replace('/', '.', $page ?? 'index');
        if ($page !== null) {
            $view .= '.index';
        }

        abort_unless(View::exists($view), 404);

        $tourTitle = null;
        $tourId = $request->query('tour');
        if (in_array($page, ['contact', 'lien-he'], true) && is_string($tourId)) {
            $titles = json_decode(file_get_contents(resource_path('views/site/generated/tour-titles.json')), true, flags: JSON_THROW_ON_ERROR);
            $tourTitle = $titles[$tourId][$locale] ?? null;
        }
        $tourSlug = $request->query('tour-slug');
        if (in_array($page, ['contact', 'lien-he'], true) && is_string($tourSlug)) {
            $tourTitle = TourTranslation::query()->where('locale', $locale)->where('slug', $tourSlug)
                ->whereHas('tour', fn ($query) => $query->published())->value('title') ?? $tourTitle;
        }
        $catalogTourId = null;
        $requestedId = $request->query('tour-id');
        if (in_array($page, ['contact', 'lien-he'], true) && is_string($requestedId) && filter_var($requestedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            $catalogTour = TourTranslation::query()->where('locale', $locale)->where('tour_id', (int) $requestedId)
                ->whereHas('tour', fn ($query) => $query->published())->first(['tour_id', 'title']);
            $catalogTourId = $catalogTour?->tour_id;
            $tourTitle = $catalogTour?->title ?? $tourTitle;
        }

        return response()->view($view, [
            'tourTitle' => $tourTitle,
            'catalogTourId' => $catalogTourId,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function catalog(Request $request, Locale $language, PublicTours $tours, ?TourCategoryTranslation $category = null): ?Response
    {
        $filters = $tours->filters($request->query());
        if ($category) {
            unset($filters['category']);
        }
        $results = $tours->catalog($language, $filters, $category);
        if (! $category && $filters === [] && $results->total() === 0) {
            return null;
        }
        $alternate = $language === Locale::English ? Locale::Vietnamese : Locale::English;
        $alternateCategory = $category?->category->translations->firstWhere('locale', '===', $alternate);

        return response()->view('site.tour-catalog', [
            'language' => $language,
            'pageTitle' => $category?->name ?? __('tours.title'),
            'pageDescription' => $category?->description ?: __('tours.intro'),
            'alternateUrl' => $alternateCategory ? PublicTours::categoryUrl($alternate, $alternateCategory->slug) : PublicTours::indexUrl($alternate),
            'indexUrl' => PublicTours::indexUrl($language),
            'catalogUrl' => $category ? PublicTours::categoryUrl($language, $category->slug) : PublicTours::indexUrl($language),
            'category' => $category,
            'filters' => $filters,
            'results' => $results->withPath($category ? PublicTours::categoryUrl($language, $category->slug) : PublicTours::indexUrl($language)),
            ...$tours->choices($language),
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function credits(): Response
    {
        return response()->view('site.generated.credits')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
