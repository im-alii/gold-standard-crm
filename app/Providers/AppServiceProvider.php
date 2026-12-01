<?php

namespace App\Providers;

use App\Models\RetentionCase;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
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

        // Sidebar badge: the Retention Queue shows the officer's own open
        // retention cases. One indexed count query, retention officers only.
        View::composer('layouts.app', function ($view): void {
            $user = Auth::user();
            $openRetentionCases = null;

            if ($user !== null && $user->hasRole('Retention Officer')) {
                $openRetentionCases = RetentionCase::query()
                    ->where('officer_id', $user->id)
                    ->where('status', 'open')
                    ->count();
            }

            $view->with('openRetentionCases', $openRetentionCases);
        });
    }
}
