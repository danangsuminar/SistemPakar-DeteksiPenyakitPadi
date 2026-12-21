<?php

namespace App\Providers;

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
        if (! $this->app->runningInConsole()) {
            $request = request();
            $host = $request->getHost();
            $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1'], true)
                || str_starts_with($host, '192.168.')
                || str_starts_with($host, '10.');

            if ($request->isSecure() || $request->header('X-Forwarded-Proto') === 'https' || ! $isLocalHost) {
                URL::forceScheme('https');
            }
        }
    }
}
