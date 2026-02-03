<?php

namespace App\Providers;

use App\Services\BlockchainService;
use App\Services\CryptoService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Load helper functions
        if (file_exists(app_path('Helpers/helpers.php'))) {
            require_once app_path('Helpers/helpers.php');
        }

        // Register CryptoService as singleton
        $this->app->singleton(CryptoService::class, function ($app) {
            return new CryptoService();
        });

        // Register BlockchainService as singleton
        $this->app->singleton(BlockchainService::class, function ($app) {
            return new BlockchainService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
