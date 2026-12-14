<?php

namespace App\Providers;

use App\Services\RestoreGuard;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // A restore that was killed mid-way leaves the app in maintenance mode.
        // Clear it once the marker is clearly abandoned, or the site stays 503.
        $this->app->make(RestoreGuard::class)->recoverStale();
    }
}
