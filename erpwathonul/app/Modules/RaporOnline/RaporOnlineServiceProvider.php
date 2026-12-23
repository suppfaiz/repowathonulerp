<?php

namespace App\Modules\RaporOnline;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Registers RaporOnline policies, routes, and Livewire components.
 */
class RaporOnlineServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $policies = [
            \App\Modules\RaporOnline\Models\GradingScheme::class => \App\Modules\RaporOnline\Policies\GradingSchemePolicy::class,
            \App\Modules\RaporOnline\Models\SubjectScore::class => \App\Modules\RaporOnline\Policies\SubjectScorePolicy::class,
            \App\Modules\RaporOnline\Models\ReportCard::class => \App\Modules\RaporOnline\Policies\ReportCardPolicy::class,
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
                'rapor-online.grading-sheet' => \App\Modules\RaporOnline\Livewire\GradingSheet::class,
                'rapor-online.report-card-directory' => \App\Modules\RaporOnline\Livewire\ReportCardDirectory::class,
                'rapor-online.chunked-pdf-exporter' => \App\Modules\RaporOnline\Livewire\ChunkedPdfExporter::class,
            ];

            foreach ($components as $alias => $component) {
                if (class_exists($component)) {
                    Livewire::component($alias, $component);
                }
            }
        }
    }
}
