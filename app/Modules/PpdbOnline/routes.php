<?php

use App\Modules\PpdbOnline\Http\Controllers\PpdbApplicantAdminController;
use App\Modules\PpdbOnline\Http\Controllers\PpdbWaveAdminController;
use App\Modules\PpdbOnline\Http\Controllers\PublicPpdbController;
use Illuminate\Support\Facades\Route;

// Public PPDB Online routes
Route::prefix('ppdb')->name('ppdb.public.')->group(function (): void {
    Route::get('/', [PublicPpdbController::class, 'landing'])->name('landing');
    Route::get('/daftar', [PublicPpdbController::class, 'form'])->name('form');
    Route::post('/daftar', [PublicPpdbController::class, 'submit'])->middleware('throttle:10,1')->name('submit');
    Route::get('/bukti', [PublicPpdbController::class, 'receipt'])->name('receipt');
    Route::get('/cek-status', [PublicPpdbController::class, 'statusForm'])->name('status');
    Route::post('/cek-status', [PublicPpdbController::class, 'checkStatus'])->middleware('throttle:15,1')->name('status.check');
    Route::post('/selesai', [PublicPpdbController::class, 'endSession'])->name('end-session');
    Route::post('/perbaikan-berkas', [PublicPpdbController::class, 'reuploadDocuments'])->middleware('throttle:10,1')->name('documents.reupload');
});

// Admin PPDB Committee routes
Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->prefix('admin/ppdb')
    ->name('ppdb.admin.')
    ->group(function (): void {
        Route::get('/waves', [PpdbWaveAdminController::class, 'index'])->name('waves.index');
        Route::post('/waves', [PpdbWaveAdminController::class, 'store'])->name('waves.store');
        Route::put('/waves/{ppdbWave:public_id}', [PpdbWaveAdminController::class, 'update'])->name('waves.update');
        Route::post('/waves/{ppdbWave:public_id}/activate', [PpdbWaveAdminController::class, 'activate'])->name('waves.activate');

        Route::get('/applicants', [PpdbApplicantAdminController::class, 'index'])->name('applicants.index');
        Route::post('/applicants/convert-batch', [PpdbApplicantAdminController::class, 'convertBatch'])->name('applicants.convert-batch');
        Route::get('/applicants/{ppdbApplicant:public_id}', [PpdbApplicantAdminController::class, 'show'])->name('applicants.show');
        Route::post('/applicants/{ppdbApplicant:public_id}/status', [PpdbApplicantAdminController::class, 'updateStatus'])->name('applicants.status');
        Route::post('/applicants/{ppdbApplicant:public_id}/convert', [PpdbApplicantAdminController::class, 'convert'])->name('applicants.convert');

        Route::get('/documents/{ppdbApplicantDocument:public_id}/download', [PpdbApplicantAdminController::class, 'downloadDocument'])->name('documents.download');
    });
