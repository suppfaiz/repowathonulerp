<?php

use App\Modules\RaporOnline\Http\Controllers\GradeEntryController;
use App\Modules\RaporOnline\Http\Controllers\GradingSchemeController;
use App\Modules\RaporOnline\Http\Controllers\PublicReportCardVerificationController;
use App\Modules\RaporOnline\Http\Controllers\ReportCardBatchPdfController;
use App\Modules\RaporOnline\Http\Controllers\ReportCardPortalController;
use App\Modules\RaporOnline\Http\Controllers\ReportCardWorkflowController;
use Illuminate\Support\Facades\Route;

// Public rate-limited QR verification endpoint (non-sensitive validity metadata only)
Route::middleware(['web', 'throttle:30,1'])
    ->get('/verify/report-card/{token}', [PublicReportCardVerificationController::class, 'show'])
    ->name('report-cards.verify-qr');

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->prefix('report-cards')
    ->name('report-cards.')
    ->group(function (): void {
        // US1 — Grading Schemes, Components & Predicate Scales
        Route::get('/schemes', [GradingSchemeController::class, 'index'])->name('schemes.index');
        Route::post('/schemes', [GradingSchemeController::class, 'store'])->name('schemes.store');
        Route::put('/schemes/{gradingScheme:public_id}', [GradingSchemeController::class, 'update'])->name('schemes.update');
        Route::post('/schemes/{gradingScheme:public_id}/activate', [GradingSchemeController::class, 'activate'])->name('schemes.activate');

        // US2 — Assignment-Scoped Teacher Grade Entry
        Route::get('/grading', [GradeEntryController::class, 'index'])->name('grading.index');
        Route::post('/grading/{teachingAssignment:public_id}', [GradeEntryController::class, 'save'])->name('grading.save');
        Route::post('/grading/{teachingAssignment:public_id}/submit', [GradeEntryController::class, 'submit'])->name('grading.submit');

        // US5 — Student & Multi-Child Guardian Report Card Portal (static /my before {reportCard:public_id})
        Route::get('/my', [ReportCardPortalController::class, 'myReportCards'])->name('my');

        // US4 — Chunked Batch PDF Export (static prefix before {reportCard:public_id})
        Route::get('/batches', [ReportCardBatchPdfController::class, 'index'])->name('batches.index');
        Route::post('/batches', [ReportCardBatchPdfController::class, 'start'])->name('batches.start');
        Route::post('/batches/{pdfBatch:public_id}/chunk', [ReportCardBatchPdfController::class, 'processChunk'])->name('batches.chunk');
        Route::get('/batches/{pdfBatch:public_id}/download', [ReportCardBatchPdfController::class, 'download'])->name('batches.download');

        // US3 — Classroom Bulk Workflow (static prefix before {reportCard:public_id})
        Route::post('/classrooms/{classroom:public_id}/verify-all', [ReportCardWorkflowController::class, 'verifyClassroom'])->name('classrooms.verify-all');
        Route::post('/classrooms/{classroom:public_id}/approve-all', [ReportCardWorkflowController::class, 'approveClassroom'])->name('classrooms.approve-all');
        Route::post('/classrooms/{classroom:public_id}/finalize-all', [ReportCardWorkflowController::class, 'finalizeClassroom'])->name('classrooms.finalize-all');
        Route::post('/classrooms/{classroom:public_id}/publish-all', [ReportCardWorkflowController::class, 'publishClassroom'])->name('classrooms.publish-all');

        // US3 — Report Card Workflow, Homeroom Notes, Revisions & Single PDF
        Route::get('/', [ReportCardWorkflowController::class, 'index'])->name('index');
        Route::get('/{reportCard:public_id}', [ReportCardWorkflowController::class, 'show'])->name('show');
        Route::put('/{reportCard:public_id}/homeroom', [ReportCardWorkflowController::class, 'updateHomeroom'])->name('homeroom.update');
        Route::post('/{reportCard:public_id}/verify', [ReportCardWorkflowController::class, 'verify'])->name('verify');
        Route::post('/{reportCard:public_id}/return-draft', [ReportCardWorkflowController::class, 'returnDraft'])->name('return-draft');
        Route::post('/{reportCard:public_id}/approve', [ReportCardWorkflowController::class, 'approve'])->name('approve');
        Route::post('/{reportCard:public_id}/finalize', [ReportCardWorkflowController::class, 'finalize'])->name('finalize');
        Route::post('/{reportCard:public_id}/publish', [ReportCardWorkflowController::class, 'publish'])->name('publish');
        Route::post('/{reportCard:public_id}/revise', [ReportCardWorkflowController::class, 'revise'])->name('revise');
        Route::get('/{reportCard:public_id}/pdf', [ReportCardWorkflowController::class, 'pdf'])->name('pdf');
    });
