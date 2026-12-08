<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetPublicLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $parameter = $request->route('locale');
        $locale = $parameter instanceof Locale ? $parameter : Locale::tryFrom((string) $parameter);
        abort_unless($locale, 404);

        $previous = app()->getLocale();
        app()->setLocale($locale->value);

        try {
            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
