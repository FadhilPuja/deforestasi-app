<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register CSV Import Service sebagai singleton
        $this->app->singleton(\App\Services\CSVImportService::class);
    }

    public function boot(): void
    {
        // Gunakan Bootstrap untuk pagination (optional)
        // Paginator::useBootstrapFive();

        // Atau gunakan Tailwind (default di Laravel 11)
        Paginator::useTailwind();
    }
}
