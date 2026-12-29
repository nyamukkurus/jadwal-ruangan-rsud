<?php

namespace App\Providers;

use App\Services\LocalEncrypter;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (! $this->app->environment('production')) {
            $this->app->singleton(Encrypter::class, fn () => new LocalEncrypter((string) config('app.key')));
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
