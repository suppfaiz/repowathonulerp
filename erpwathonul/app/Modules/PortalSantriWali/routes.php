<?php

use App\Modules\KeuanganPondok\Http\Controllers\TransferController;
use App\Modules\PortalSantriWali\Http\Controllers\PortalOperasionalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->prefix('portal/billing')
    ->name('portal.billing.')
    ->group(function (): void {
        Route::get('/', [PortalOperasionalController::class, 'billing'])->name('index');
        Route::get('/{invoice:public_id}/bayar', [TransferController::class, 'pay'])->name('pay');
        Route::post('/{invoice:public_id}/bayar', [TransferController::class, 'submit'])->name('submit');
    });

Route::get('/portal/santri', [PortalOperasionalController::class, 'profiles'])
    ->middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->name('portal.students.index');

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->prefix('portal/operasional')
    ->name('portal.operational.')
    ->group(function (): void {
        Route::get('/', [PortalOperasionalController::class, 'index'])->name('index');
        Route::get('/payments/{paymentTransaction:public_id}/receipt', [PortalOperasionalController::class, 'downloadReceipt'])->name('receipt');
    });
