<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('gateway', function (Request $request) {
            $key = $request->attributes->get('apiKey');

            return Limit::perMinute(config('whatsapp.rate_limit_per_minute'))
                ->by($key?->id ?: $request->ip());
        });
    }
}
