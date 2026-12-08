<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SiteController
{
    public function __invoke(string $locale, ?string $page = null): Response
    {
        App::setLocale($locale);

        $view = 'site.generated.'.$locale.'.'.str_replace('/', '.', $page ?? 'index');
        if ($page !== null) {
            $view .= '.index';
        }

        abort_unless(View::exists($view), 404);

        return response()->view($view)->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function credits(): Response
    {
        return response()->view('site.generated.credits')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
