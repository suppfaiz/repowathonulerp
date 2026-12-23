<?php

use App\Modules\ManajemenAkademik\Http\Controllers\AcademicCalendarController;
use App\Modules\ManajemenAkademik\Http\Controllers\AcademicProgressionController;
use App\Modules\ManajemenAkademik\Http\Controllers\ClassroomController;
use App\Modules\ManajemenAkademik\Http\Controllers\CurriculumSubjectController;
use App\Modules\ManajemenAkademik\Http\Controllers\ScheduleController;
use App\Modules\ManajemenAkademik\Http\Controllers\StudentEnrollmentController;
use App\Modules\ManajemenAkademik\Http\Controllers\TeachingAssignmentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->prefix('academic')
    ->name('academic.')
    ->group(function (): void {
        // US1 — Academic Calendar & Curricula
        Route::get('/calendar', [AcademicCalendarController::class, 'index'])->name('calendar.index');
        Route::post('/years', [AcademicCalendarController::class, 'storeYear'])->name('years.store');
        Route::put('/years/{academicYear:public_id}', [AcademicCalendarController::class, 'updateYear'])->name('years.update');
        Route::delete('/years/{academicYear:public_id}', [AcademicCalendarController::class, 'destroyYear'])->name('years.destroy');
        Route::post('/years/{academicYear:public_id}/activate', [AcademicCalendarController::class, 'activateYear'])->name('years.activate');

        Route::post('/semesters', [AcademicCalendarController::class, 'storeSemester'])->name('semesters.store');
        Route::put('/semesters/{semester:public_id}', [AcademicCalendarController::class, 'updateSemester'])->name('semesters.update');
        Route::delete('/semesters/{semester:public_id}', [AcademicCalendarController::class, 'destroySemester'])->name('semesters.destroy');
        Route::post('/semesters/{semester:public_id}/activate', [AcademicCalendarController::class, 'activateSemester'])->name('semesters.activate');

        Route::get('/curricula', [CurriculumSubjectController::class, 'index'])->name('curricula.index');
        Route::post('/curricula', [CurriculumSubjectController::class, 'storeCurriculum'])->name('curricula.store');
        Route::put('/curricula/{curriculum:public_id}', [CurriculumSubjectController::class, 'updateCurriculum'])->name('curricula.update');

        Route::post('/subjects', [CurriculumSubjectController::class, 'storeSubject'])->name('subjects.store');
        Route::put('/subjects/{subject:public_id}', [CurriculumSubjectController::class, 'updateSubject'])->name('subjects.update');
        Route::post('/subjects/{subject:public_id}/toggle-status', [CurriculumSubjectController::class, 'toggleSubjectStatus'])->name('subjects.toggle');

        // US2 — Classrooms, Homeroom Teachers & Teaching Assignments
        Route::get('/classrooms', [ClassroomController::class, 'index'])->name('classrooms.index');
        Route::get('/classrooms/create', [ClassroomController::class, 'create'])->name('classrooms.create');
        Route::post('/classrooms', [ClassroomController::class, 'store'])->name('classrooms.store');
        Route::get('/classrooms/{classroom:public_id}', [ClassroomController::class, 'show'])->name('classrooms.show');
        Route::get('/classrooms/{classroom:public_id}/edit', [ClassroomController::class, 'edit'])->name('classrooms.edit');
        Route::put('/classrooms/{classroom:public_id}', [ClassroomController::class, 'update'])->name('classrooms.update');

        Route::post('/teaching-assignments', [TeachingAssignmentController::class, 'store'])->name('teaching-assignments.store');
        Route::delete('/teaching-assignments/{teachingAssignment:public_id}', [TeachingAssignmentController::class, 'destroy'])->name('teaching-assignments.destroy');

        // US4 — Student Enrollments, Transfers & Self-Scoped Academic View
        Route::post('/enrollments', [StudentEnrollmentController::class, 'store'])->name('enrollments.store');
        Route::post('/enrollments/{studentEnrollment:public_id}/transfer', [StudentEnrollmentController::class, 'transfer'])->name('enrollments.transfer');
        Route::get('/my', [StudentEnrollmentController::class, 'myAcademic'])->name('my');

        // US3 — Weekly Lesson Schedules & DomPDF Export (static /pdf before {scheduleSlot:public_id})
        Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::get('/schedules/pdf', [ScheduleController::class, 'pdf'])->name('schedules.pdf');
        Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::put('/schedules/{scheduleSlot:public_id}', [ScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('/schedules/{scheduleSlot:public_id}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

        // US5 — Mass Promotion, Retention & Graduation
        Route::get('/progression', [AcademicProgressionController::class, 'index'])->name('progression.index');
        Route::post('/progression/promote', [AcademicProgressionController::class, 'promote'])->name('progression.promote');
        Route::post('/progression/graduate', [AcademicProgressionController::class, 'graduate'])->name('progression.graduate');
    });
