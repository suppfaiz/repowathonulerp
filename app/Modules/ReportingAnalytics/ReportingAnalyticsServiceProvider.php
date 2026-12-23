<?php

namespace App\Modules\ReportingAnalytics;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registers ReportingAnalytics routes.
 */
class ReportingAnalyticsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (file_exists(__DIR__.'/routes.php')) {
            Route::middleware('web')->group(__DIR__.'/routes.php');
        }
    }
}
