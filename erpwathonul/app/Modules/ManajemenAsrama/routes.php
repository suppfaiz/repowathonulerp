<?php

use App\Modules\ManajemenAsrama\Http\Controllers\DormitoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->prefix('dormitories')
    ->name('dormitories.')
    ->group(function (): void {
        Route::get('/', [DormitoryController::class, 'index'])->name('index');
        Route::post('/buildings', [DormitoryController::class, 'storeBuilding'])->name('buildings.store');
        Route::put('/buildings/{dormitoryBuilding:public_id}', [DormitoryController::class, 'updateBuilding'])->name('buildings.update');
        Route::post('/rooms', [DormitoryController::class, 'storeRoom'])->name('rooms.store');
        Route::put('/rooms/{dormitoryRoom:public_id}', [DormitoryController::class, 'updateRoom'])->name('rooms.update');
        Route::post('/placements', [DormitoryController::class, 'storePlacement'])->name('placements.store');
    });
