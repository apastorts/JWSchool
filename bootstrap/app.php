<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Passport\Http\Middleware\CreateFreshApiToken;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->redirectUsersTo('/');

        // Lets the pages call the API as the logged in user.
        $middleware->web(append: [SetLocale::class, CreateFreshApiToken::class]);
        $middleware->api(prepend: 'throttle:60,1');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
