<?php

namespace App\Providers;

use App\Models\MilkCollection;
use App\Observers\DairyActivityObserver;
use App\Observers\MilkCollectionNotificationObserver;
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

        // Send push + in-app notification to the farmer when a milk collection is created
        MilkCollection::observe(MilkCollectionNotificationObserver::class);
    }
}
