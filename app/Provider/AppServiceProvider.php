<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator; // Tambahkan ini agar pagination bootstrap jalan
use App\Services\GoogleScholar\FakeGoogleScholarDriver;
use App\Services\GoogleScholar\GoogleScholarDriver;
use App\Services\GoogleScholar\HttpGoogleScholarDriver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(GoogleScholarDriver::class, function ($app) {
            return match (config('services.google_scholar.driver', 'fake')) {
                'http' => $app->make(HttpGoogleScholarDriver::class),
                default => $app->make(FakeGoogleScholarDriver::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Gunakan Bootstrap 5 untuk pagination (agar tampilan tabel rapi)
        Paginator::useBootstrapFive();
    }
}
