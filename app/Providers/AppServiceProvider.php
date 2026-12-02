<?php

namespace App\Providers;

use App\Models\RetentionCase;
use App\Models\User;
use App\Services\Telephony\NullTelephonyProvider;
use App\Services\Telephony\TelephonyProviderInterface;
use App\Services\Telephony\TwilioTelephonyProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Telephony provider is chosen by TELEPHONY_PROVIDER: 'twilio'
        // places real calls, anything else is demo mode (no real voice).
        // The binding reads config at resolution time, so tests can flip
        // the provider with config(['telephony.provider' => 'twilio']).
        $this->app->bind(TelephonyProviderInterface::class, function () {
            return match (config('telephony.provider')) {
                'twilio' => new TwilioTelephonyProvider,
                default => new NullTelephonyProvider,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // AdminLTE/Bootstrap 5 app: Laravel's default pagination views are
        // Tailwind-styled and render broken without Tailwind CSS loaded.
        Paginator::useBootstrapFive();

        // Super admin bypass: the Owner passes every permission check —
        // including permissions created later — without assignment.
        Gate::before(function (?User $user): ?bool {
            return $user?->hasRole('Owner') ? true : null;
        });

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
