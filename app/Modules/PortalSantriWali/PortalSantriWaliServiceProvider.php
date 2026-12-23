<?php

namespace App\Modules\PortalSantriWali;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registers PortalSantriWali operational portal routes.
 */
class PortalSantriWaliServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (file_exists(__DIR__.'/routes.php')) {
            Route::middleware('web')->group(__DIR__.'/routes.php');
        }
    }
}
