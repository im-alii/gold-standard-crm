<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // AdminLTE/Bootstrap 5 app: Laravel's default pagination views are
        // Tailwind-styled and render broken without Tailwind CSS loaded.
        Paginator::useBootstrapFive();
    }
}
