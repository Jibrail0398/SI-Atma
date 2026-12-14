<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationActivity;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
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
        Carbon::setLocale(config('app.locale', 'id'));

        Event::subscribe(LogAuthenticationActivity::class);

        RateLimiter::for('packets-public', static function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
