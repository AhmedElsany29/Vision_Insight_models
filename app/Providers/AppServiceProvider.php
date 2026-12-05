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
         // Force HTTPS in production
         if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Auto-run migrations in production on first visit
        if (app()->environment('production')) {
            try {
                \Artisan::call('migrate', ['--force' => true]);
            } catch (\Exception $e) {
                // Log error but don't break the app
                \Log::error('Auto-migration failed: ' . $e->getMessage());
            }
        }
    }
}
