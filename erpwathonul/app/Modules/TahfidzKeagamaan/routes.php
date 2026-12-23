<?php

use App\Modules\TahfidzKeagamaan\Http\Controllers\TahfidzController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->prefix('tahfidz')
    ->name('tahfidz.')
    ->group(function (): void {
        Route::get('/', [TahfidzController::class, 'index'])->name('index');
        Route::post('/records', [TahfidzController::class, 'storeRecord'])->name('records.store');
        Route::post('/activities', [TahfidzController::class, 'storeActivity'])->name('activities.store');
    });
