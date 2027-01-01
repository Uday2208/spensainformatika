<?php

namespace App\Providers;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // XAMPP serves from project root (not public/), so override public_path on local only
        if (! isset($_SERVER['VERCEL']) && ! isset($_ENV['VERCEL']) && ! getenv('VERCEL')) {
            $this->app->usePublicPath($this->app->basePath());
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Bahasa antarmuka selalu Indonesia, apa pun APP_LOCALE di server.
        App::setLocale('id');
        Carbon::setLocale('id');
        \Illuminate\Support\Carbon::setLocale('id');
        if (isset($_SERVER['VERCEL']) || isset($_ENV['VERCEL']) || getenv('VERCEL') || config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->input('username').'|'.$request->ip());
        });

        if (! app()->runningInConsole()) {
            View::composer('*', function ($view) {
                try {
                    // Hanya setting publik (whitelist); setting rahasia
                    // seperti API key tidak dimuat ke halaman mana pun.
                    $settings = Setting::publik();
                    $view->with('app_settings', $settings);
                } catch (\Exception $e) {
                    $view->with('app_settings', []);
                }
            });
        }
    }
}
