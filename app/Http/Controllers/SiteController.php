<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\TourCategoryTranslation;
use App\Models\TourTranslation;
use App\Services\PublicTours;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SiteController
{
    public function __invoke(Request $request, TourPageController $tourPage, PublicTours $tours, string $locale, ?string $page = null): Response
    {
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

        $context = $page === $language->contactPage() ? $this->contactContext($request, $language) : [];

        return response()->view($view, $context)->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function contactContext(Request $request, Locale $language): array
    {
        $locale = $language->value;
        $alternate = $language->alternate();
        $contextQuery = [];
        $service = $request->query('service');
        if (is_string($service) && array_key_exists($service, __('inquiry.services'))) {
            $contextQuery['service'] = $service;
        }

        $published = TourTranslation::query()->where('locale', $locale)->whereHas('tour', fn ($query) => $query->published());
        $tour = null;
        $id = $request->query('tour-id');
        if (is_string($id) && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            $tour = (clone $published)->where('tour_id', (int) $id)->first(['tour_id', 'title']);
        }
        $slug = $request->query('tour-slug');
        if (! $tour && is_string($slug) && strlen($slug) <= 160) {
            $tour = $published->where('slug', $slug)->first(['tour_id', 'title']);
        }

        $title = $tour?->title;
        $legacy = $request->query('tour');
        if ($tour) {
            $contextQuery['tour-id'] = $tour->tour_id;
        } elseif (is_string($legacy)) {
            $titles = json_decode(file_get_contents(resource_path('views/site/generated/tour-titles.json')), true, flags: JSON_THROW_ON_ERROR);
            $title = $titles[$legacy][$locale] ?? null;
            if ($title && isset($titles[$legacy][$alternate->value])) {
                $contextQuery['tour'] = $legacy;
            }
        }

        return [
            'tourTitle' => $title,
            'catalogTourId' => $tour?->tour_id,
            'alternateContactUrl' => route('site.page', [
                'locale' => $alternate->value,
                'page' => $alternate->contactPage(),
                ...$contextQuery,
            ], absolute: false),
        ];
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
        $alternate = $language->alternate();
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
