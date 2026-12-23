<?php

use App\Modules\KeuanganPondok\Http\Controllers\FinanceController;
use App\Modules\KeuanganPondok\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->prefix('finance')
    ->name('finance.')
    ->group(function (): void {
        Route::get('/', [FinanceController::class, 'index'])->name('index');
        Route::get('/reconciliation', [TransferController::class, 'index'])->name('reconciliation.index');
        Route::put('/reconciliation/bank', [TransferController::class, 'saveBank'])->name('reconciliation.bank');
        Route::get('/reconciliation/{transfer:public_id}/proof', [TransferController::class, 'proof'])->name('reconciliation.proof');
        Route::post('/reconciliation/{transfer:public_id}/review', [TransferController::class, 'review'])->name('reconciliation.review');

        Route::post('/fee-types', [FinanceController::class, 'storeFeeType'])->name('fee-types.store');
        Route::put('/fee-types/{feeType:public_id}', [FinanceController::class, 'updateFeeType'])->name('fee-types.update');

        Route::post('/invoices', [FinanceController::class, 'storeInvoice'])->name('invoices.store');
        Route::post('/invoices/generate-batch', [FinanceController::class, 'generateBatch'])->name('invoices.generate-batch');
        Route::get('/invoices/{studentInvoice:public_id}', [FinanceController::class, 'showInvoice'])->name('invoices.show');
        Route::post('/invoices/{studentInvoice:public_id}/payments', [FinanceController::class, 'storePayment'])->name('payments.store');
        Route::post('/invoices/{studentInvoice:public_id}/void', [FinanceController::class, 'voidInvoice'])->name('invoices.void');

        Route::post('/payments/{paymentTransaction:public_id}/void', [FinanceController::class, 'voidPayment'])->name('payments.void');
        Route::get('/payments/{paymentTransaction:public_id}/receipt', [FinanceController::class, 'downloadReceipt'])->name('payments.receipt');
    });
