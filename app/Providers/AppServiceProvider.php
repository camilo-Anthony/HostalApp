<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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
        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.hostal');
        \Illuminate\Pagination\Paginator::defaultSimpleView('vendor.pagination.hostal');

        if ($this->app->environment('local')) {
            set_time_limit(120);
        }

        // Force HTTPS in production (Render handles TLS termination)
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
