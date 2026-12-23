<?php

namespace App\Modules\MasterDataPegawai;

use App\Modules\MasterDataPegawai\Livewire\StaffDirectory;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataPegawai\Policies\StaffPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Registers MasterDataPegawai policies, routes, and Livewire components.
 */
class MasterDataPegawaiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (class_exists(StaffMember::class) && class_exists(StaffPolicy::class)) {
            Gate::policy(StaffMember::class, StaffPolicy::class);
        }

        if (file_exists(__DIR__.'/routes.php')) {
            Route::middleware('web')->group(__DIR__.'/routes.php');
        }

        if (class_exists(Livewire::class) && class_exists(StaffDirectory::class)) {
            Livewire::component('master-data-pegawai.staff-directory', StaffDirectory::class);
        }
    }
}
