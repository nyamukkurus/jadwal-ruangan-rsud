<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\LocalEncrypter;
use Illuminate\Contracts\Encryption\Encrypter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Encrypter::class,fn()=>new LocalEncrypter((string)config('app.key')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
