<?php

namespace App\Providers;

use App\Observers\DairyActivityObserver;
use Illuminate\Pagination\Paginator;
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
        Paginator::useTailwind();

        // Register automatic add/update/delete activity tracking across dairy models
        foreach (array_keys(DairyActivityObserver::trackedModels()) as $modelClass) {
            if (class_exists($modelClass)) {
                $modelClass::observe(DairyActivityObserver::class);
            }
        }
    }
}
