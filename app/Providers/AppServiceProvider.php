<?php

namespace App\Providers;

use App\Services\Estado\VerificadorBaseDatos;
use App\Services\Estado\VerificadorMongoDb;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(VerificadorBaseDatos::class, VerificadorMongoDb::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
