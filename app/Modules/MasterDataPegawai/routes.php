<?php

use App\Modules\MasterDataPegawai\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])->group(function (): void {
    Route::get('/master-data/staff', [StaffController::class, 'index'])
        ->name('master-data.staff.index');
    Route::get('/master-data/staff/create', [StaffController::class, 'create'])
        ->name('master-data.staff.create');
    Route::post('/master-data/staff', [StaffController::class, 'store'])
        ->name('master-data.staff.store');
    Route::get('/master-data/staff/export', [StaffController::class, 'export'])
        ->name('master-data.staff.export');
    Route::get('/master-data/staff/{staffMember:public_id}', [StaffController::class, 'show'])
        ->name('master-data.staff.show');
    Route::get('/master-data/staff/{staffMember:public_id}/edit', [StaffController::class, 'edit'])
        ->name('master-data.staff.edit');
    Route::put('/master-data/staff/{staffMember:public_id}', [StaffController::class, 'update'])
        ->name('master-data.staff.update');
    Route::delete('/master-data/staff/{staffMember:public_id}', [StaffController::class, 'destroy'])
        ->name('master-data.staff.archive');
    Route::post('/master-data/staff/{publicId}/restore', [StaffController::class, 'restore'])
        ->name('master-data.staff.restore');
    Route::get('/master-data/staff/{staffMember:public_id}/photo', [StaffController::class, 'photo'])
        ->name('master-data.staff.photo');
});
