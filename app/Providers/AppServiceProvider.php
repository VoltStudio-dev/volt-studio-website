<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        if (config('database.default') === 'sqlite') {
            try {
                DB::statement('PRAGMA journal_mode=WAL');
            } catch (\Throwable) {
                // WAL is optional; SQLite continues with its default journal mode.
            }
        }

        $key = (string) config('app.key');

        RateLimiter::for('contact', fn (Request $request): Limit => Limit::perMinutes(10, 3)
            ->by(hash('sha256', $request->ip().$key)));

        RateLimiter::for('demo-writes', fn (Request $request): Limit => Limit::perMinute((int) config('demo.throttle_writes', 60))
            ->by(hash('sha256', $request->ip().$key)));

        RateLimiter::for('demo-reset', fn (Request $request): Limit => Limit::perMinute((int) config('demo.throttle_reset', 5))
            ->by(hash('sha256', $request->ip().$key)));
    }
}
