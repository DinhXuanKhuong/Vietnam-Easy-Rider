<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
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

        return response()->view($view, [
            'tourTitle' => $tourTitle,
            'publishedTours' => $page === $section ? $tours->catalog($language) : null,
            'tourLanguage' => $language,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function credits(): Response
    {
        return response()->view('site.generated.credits')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
