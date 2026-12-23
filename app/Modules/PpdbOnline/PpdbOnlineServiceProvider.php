<?php

namespace App\Modules\PpdbOnline;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Registers PpdbOnline policies, public/admin PPDB routes, and Livewire directory components.
 */
class PpdbOnlineServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $policies = [
            \App\Modules\PpdbOnline\Models\PpdbWave::class => \App\Modules\PpdbOnline\Policies\PpdbWavePolicy::class,
            \App\Modules\PpdbOnline\Models\PpdbApplicant::class => \App\Modules\PpdbOnline\Policies\PpdbApplicantPolicy::class,
        ];

        foreach ($policies as $model => $policy) {
            if (class_exists($model) && class_exists($policy)) {
                Gate::policy($model, $policy);
            }
        }

        if (file_exists(__DIR__.'/routes.php')) {
            Route::middleware('web')->group(__DIR__.'/routes.php');
        }

        if (class_exists(Livewire::class)) {
            $components = [
                'ppdb-online.ppdb-applicant-directory' => \App\Modules\PpdbOnline\Livewire\PpdbApplicantDirectory::class,
            ];

            foreach ($components as $alias => $component) {
                if (class_exists($component)) {
                    Livewire::component($alias, $component);
                }
            }
        }
    }
}
