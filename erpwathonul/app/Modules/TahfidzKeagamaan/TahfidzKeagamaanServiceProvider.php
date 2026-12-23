<?php

namespace App\Modules\TahfidzKeagamaan;

use App\Modules\TahfidzKeagamaan\Models\ReligiousActivity;
use App\Modules\TahfidzKeagamaan\Models\TahfidzRecord;
use App\Modules\TahfidzKeagamaan\Policies\ReligiousActivityPolicy;
use App\Modules\TahfidzKeagamaan\Policies\TahfidzRecordPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registers TahfidzKeagamaan policies and routes.
 */
class TahfidzKeagamaanServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $policies = [
            TahfidzRecord::class => TahfidzRecordPolicy::class,
            ReligiousActivity::class => ReligiousActivityPolicy::class,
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
