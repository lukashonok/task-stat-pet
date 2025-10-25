<?php

namespace App\Providers;

use App\Services\ProductImport\CsvReader;
use App\Services\ProductImport\ProductImporter;
use App\Services\ProductImport\Rules\DiscontinuedRule;
use App\Services\ProductImport\Rules\RangeRule;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ProductImporter::class, function ($app) {
            return ProductImporter::getSnapshot(ProductImporter::SNAPSHOT_CSV_STOCK);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        
    }
}
