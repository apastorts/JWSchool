<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Shows the app in the language the user chose with the ES / EN switch.
 */
class SetLocale
{
    const LANGUAGES = ['es', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->cookie('locale');

        if (in_array($locale, self::LANGUAGES, true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
