<?php

namespace App\Modules\ManajemenAkademik;

use App\Modules\ManajemenAkademik\Livewire\ClassroomDirectory;
use App\Modules\ManajemenAkademik\Livewire\EnrollmentRoster;
use App\Modules\ManajemenAkademik\Livewire\ScheduleBoard;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Curriculum;
use App\Modules\ManajemenAkademik\Models\ScheduleSlot;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Policies\AcademicCalendarPolicy;
use App\Modules\ManajemenAkademik\Policies\ClassroomPolicy;
use App\Modules\ManajemenAkademik\Policies\CurriculumPolicy;
use App\Modules\ManajemenAkademik\Policies\SchedulePolicy;
use App\Modules\ManajemenAkademik\Policies\StudentEnrollmentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Registers ManajemenAkademik policies, routes, and Livewire components.
 */
class ManajemenAkademikServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $policies = [
            AcademicYear::class => AcademicCalendarPolicy::class,
            Curriculum::class => CurriculumPolicy::class,
            Classroom::class => ClassroomPolicy::class,
            StudentEnrollment::class => StudentEnrollmentPolicy::class,
            ScheduleSlot::class => SchedulePolicy::class,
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
                'manajemen-akademik.classroom-directory' => ClassroomDirectory::class,
                'manajemen-akademik.enrollment-roster' => EnrollmentRoster::class,
                'manajemen-akademik.schedule-board' => ScheduleBoard::class,
            ];

            foreach ($components as $alias => $component) {
                if (class_exists($component)) {
                    Livewire::component($alias, $component);
                }
            }
        }
    }
}
