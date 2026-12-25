<?php

declare(strict_types=1);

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
        $this->app->register(RepositoryServiceProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('store-login', static function (Request $request) {
            $identifier = $request->input('identifier') ?? $request->input('phone') ?? $request->input('email');
            $key = is_string($identifier) ? mb_strtolower(trim($identifier)) : '';

            return [
                Limit::perMinute(60)->by('ip:'.$request->ip()),
                Limit::perMinute(10)->by('login:'.$request->ip().'|'.hash('sha256', $key)),
            ];
        });
    }
}
