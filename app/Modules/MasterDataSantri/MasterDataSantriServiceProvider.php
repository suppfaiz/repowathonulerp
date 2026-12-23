<?php

namespace App\Modules\MasterDataSantri;

use App\Modules\MasterDataSantri\Livewire\GuardianDirectory;
use App\Modules\MasterDataSantri\Livewire\StudentDirectory;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\PersonDocument;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Policies\EducationUnitPolicy;
use App\Modules\MasterDataSantri\Policies\GuardianPolicy;
use App\Modules\MasterDataSantri\Policies\PersonDocumentPolicy;
use App\Modules\MasterDataSantri\Policies\StudentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Registers MasterDataSantri policies, routes, and Livewire components.
 */
class MasterDataSantriServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(EducationUnit::class, EducationUnitPolicy::class);

        if (class_exists(Student::class) && class_exists(StudentPolicy::class)) {
            Gate::policy(Student::class, StudentPolicy::class);
        }

        if (class_exists(Guardian::class) && class_exists(GuardianPolicy::class)) {
            Gate::policy(Guardian::class, GuardianPolicy::class);
        }

        if (class_exists(PersonDocument::class) && class_exists(PersonDocumentPolicy::class)) {
            Gate::policy(PersonDocument::class, PersonDocumentPolicy::class);
        }

        if (file_exists(__DIR__.'/routes.php')) {
            Route::middleware('web')->group(__DIR__.'/routes.php');
        }

        if (class_exists(Livewire::class)) {
            if (class_exists(StudentDirectory::class)) {
                Livewire::component('master-data-santri.student-directory', StudentDirectory::class);
            }
            if (class_exists(GuardianDirectory::class)) {
                Livewire::component('master-data-santri.guardian-directory', GuardianDirectory::class);
            }
        }
    }
}
