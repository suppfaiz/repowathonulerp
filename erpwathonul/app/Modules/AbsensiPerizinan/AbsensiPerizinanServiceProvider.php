<?php

namespace App\Modules\AbsensiPerizinan;

use App\Modules\AbsensiPerizinan\Models\StudentAttendance;
use App\Modules\AbsensiPerizinan\Models\StudentPermission;
use App\Modules\AbsensiPerizinan\Policies\StudentAttendancePolicy;
use App\Modules\AbsensiPerizinan\Policies\StudentPermissionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registers AbsensiPerizinan policies and routes.
 */
class AbsensiPerizinanServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $policies = [
            StudentAttendance::class => StudentAttendancePolicy::class,
            StudentPermission::class => StudentPermissionPolicy::class,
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
