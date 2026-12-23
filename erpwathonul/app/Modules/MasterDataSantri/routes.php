<?php

use App\Modules\MasterDataSantri\Http\Controllers\EducationUnitController;
use App\Modules\MasterDataSantri\Http\Controllers\GuardianController;
use App\Modules\MasterDataSantri\Http\Controllers\PersonDocumentController;
use App\Modules\MasterDataSantri\Http\Controllers\StudentController;
use App\Modules\MasterDataSantri\Http\Controllers\StudentImportExportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])->group(function (): void {
    Route::get('/master-data/education-units', [EducationUnitController::class, 'index'])
        ->name('master-data.education-units.index');
    Route::post('/master-data/education-units', [EducationUnitController::class, 'store'])
        ->name('master-data.education-units.store');
    Route::put('/master-data/education-units/{educationUnit:public_id}', [EducationUnitController::class, 'update'])
        ->name('master-data.education-units.update');

    Route::get('/master-data/students', [StudentController::class, 'index'])
        ->name('master-data.students.index');
    Route::get('/master-data/students/create', [StudentController::class, 'create'])
        ->name('master-data.students.create');
    Route::post('/master-data/students', [StudentController::class, 'store'])
        ->name('master-data.students.store');
    Route::get('/master-data/students/import', [StudentImportExportController::class, 'showImportForm'])
        ->name('master-data.students.import.form');
    Route::get('/master-data/students/import/template', [StudentImportExportController::class, 'downloadTemplate'])
        ->name('master-data.students.import.template');
    Route::post('/master-data/students/import', [StudentImportExportController::class, 'import'])
        ->name('master-data.students.import.store');
    Route::get('/master-data/students/export', [StudentImportExportController::class, 'export'])
        ->name('master-data.students.export');
    Route::get('/master-data/students/{student:public_id}', [StudentController::class, 'show'])
        ->name('master-data.students.show');
    Route::get('/master-data/students/{student:public_id}/biodata-pdf', [StudentImportExportController::class, 'biodataPdf'])
        ->name('master-data.students.biodata-pdf');
    Route::get('/master-data/students/{student:public_id}/edit', [StudentController::class, 'edit'])
        ->name('master-data.students.edit');
    Route::put('/master-data/students/{student:public_id}', [StudentController::class, 'update'])
        ->name('master-data.students.update');
    Route::delete('/master-data/students/{student:public_id}', [StudentController::class, 'archive'])
        ->name('master-data.students.archive');
    Route::post('/master-data/students/{publicId}/restore', [StudentController::class, 'restore'])
        ->name('master-data.students.restore');
    Route::get('/master-data/students/{student:public_id}/photo', [StudentController::class, 'photo'])
        ->name('master-data.students.photo');

    Route::post('/master-data/students/{student:public_id}/guardians', [GuardianController::class, 'attachStudent'])
        ->name('master-data.students.guardians.attach');
    Route::delete('/master-data/students/{student:public_id}/guardians/{guardian:public_id}', [GuardianController::class, 'detachStudent'])
        ->name('master-data.students.guardians.detach');

    Route::get('/master-data/guardians', [GuardianController::class, 'index'])
        ->name('master-data.guardians.index');
    Route::get('/master-data/guardians/create', [GuardianController::class, 'create'])
        ->name('master-data.guardians.create');
    Route::post('/master-data/guardians', [GuardianController::class, 'store'])
        ->name('master-data.guardians.store');
    Route::get('/master-data/guardians/{guardian:public_id}', [GuardianController::class, 'show'])
        ->name('master-data.guardians.show');
    Route::post('/master-data/guardians/{guardian:public_id}/students', [GuardianController::class, 'attachChild'])
        ->name('master-data.guardians.students.attach');
    Route::get('/master-data/guardians/{guardian:public_id}/edit', [GuardianController::class, 'edit'])
        ->name('master-data.guardians.edit');
    Route::put('/master-data/guardians/{guardian:public_id}', [GuardianController::class, 'update'])
        ->name('master-data.guardians.update');
    Route::delete('/master-data/guardians/{guardian:public_id}', [GuardianController::class, 'destroy'])
        ->name('master-data.guardians.destroy');

    Route::post('/master-data/documents/{ownerType}/{publicId}', [PersonDocumentController::class, 'store'])
        ->whereIn('ownerType', ['student', 'staff'])
        ->name('master-data.documents.store');
    Route::get('/master-data/documents/{document:public_id}/download', [PersonDocumentController::class, 'download'])
        ->name('master-data.documents.download');
    Route::delete('/master-data/documents/{document:public_id}', [PersonDocumentController::class, 'destroy'])
        ->name('master-data.documents.destroy');
});
