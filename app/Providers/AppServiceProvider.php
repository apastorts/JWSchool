<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // The pages are styled with Bootstrap 4, not with Laravel's default Tailwind.
        Paginator::defaultView('components.pages');
    }
}
