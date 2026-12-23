<?php

namespace App\Modules\ManajemenAsrama;

use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\ManajemenAsrama\Models\DormitoryPlacement;
use App\Modules\ManajemenAsrama\Models\DormitoryRoom;
use App\Modules\ManajemenAsrama\Policies\DormitoryBuildingPolicy;
use App\Modules\ManajemenAsrama\Policies\DormitoryPlacementPolicy;
use App\Modules\ManajemenAsrama\Policies\DormitoryRoomPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registers ManajemenAsrama policies and routes.
 */
class ManajemenAsramaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $policies = [
            DormitoryBuilding::class => DormitoryBuildingPolicy::class,
            DormitoryRoom::class => DormitoryRoomPolicy::class,
            DormitoryPlacement::class => DormitoryPlacementPolicy::class,
        ];

        foreach ($policies as $model => $policy) {
            if (class_exists($model) && class_exists($policy)) {
                Gate::policy($model, $policy);
            }
        }

        if (file_exists(__DIR__.'/routes.php')) {
            Route::middleware('web')->group(__DIR__.'/routes.php');
        }
    }
}
