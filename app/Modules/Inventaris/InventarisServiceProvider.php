<?php

namespace App\Modules\Inventaris;

use App\Modules\CoreSystem\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class InventarisServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('view-asset-register', fn (User $user) => $user->isSuperAdmin() || $user->canAny(['assets.view', 'assets.manage']));
        Route::middleware('web')->group(__DIR__.'/routes.php');
    }
}
