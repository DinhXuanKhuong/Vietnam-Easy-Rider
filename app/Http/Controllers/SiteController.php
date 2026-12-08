<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SiteController
{
    public function __invoke(Request $request, string $locale, ?string $page = null): Response
    {
        App::setLocale($locale);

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

        return response()->view($view, ['tourTitle' => $tourTitle])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function credits(): Response
    {
        return response()->view('site.generated.credits')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
