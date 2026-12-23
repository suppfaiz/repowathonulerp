<?php

use App\Modules\ReportingAnalytics\Http\Controllers\OperationalReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->prefix('reports')
    ->name('reports.')
    ->group(function (): void {
        Route::get('/', [OperationalReportController::class, 'index'])->name('index');
        Route::get('/export-csv', [OperationalReportController::class, 'exportCsv'])->name('export-csv');
        Route::get('/export-pdf', [OperationalReportController::class, 'exportPdf'])->name('export-pdf');
    });
