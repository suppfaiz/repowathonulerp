<?php

use App\Modules\CoreSystem\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Modules\CoreSystem\Http\Controllers\Auth\EmailChallengeController;
use App\Modules\CoreSystem\Http\Controllers\Auth\MfaChallengeController;
use App\Modules\CoreSystem\Http\Controllers\Auth\PasswordResetController;
use App\Modules\CoreSystem\Http\Controllers\DashboardController;
use App\Modules\CoreSystem\Http\Controllers\ProfileController;
use App\Modules\CoreSystem\Http\Controllers\RoleController;
use App\Modules\CoreSystem\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/login/email', [EmailChallengeController::class, 'show'])->name('login.email');
    Route::post('/login/email', [EmailChallengeController::class, 'verify'])->name('login.email.verify');
    Route::post('/login/email/resend', [EmailChallengeController::class, 'resend'])->name('login.email.resend');

    Route::get('/forgot-password', [PasswordResetController::class, 'createRequest'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'createReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'storeReset'])->name('password.update');

    Route::get('/mfa/challenge', [MfaChallengeController::class, 'create'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [MfaChallengeController::class, 'store'])
        ->middleware('throttle:mfa')
        ->name('mfa.verify');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/profile/mfa', [ProfileController::class, 'editMfa'])->name('profile.mfa.edit');
    Route::post('/profile/mfa', [ProfileController::class, 'storeMfa'])->name('profile.mfa.store');
    Route::delete('/profile/mfa', [ProfileController::class, 'destroyMfa'])->name('profile.mfa.destroy');

    Route::get('/system/roles', [RoleController::class, 'index'])->name('system.roles.index');
    Route::get('/system/roles/create', [RoleController::class, 'create'])->name('system.roles.create');
    Route::post('/system/roles', [RoleController::class, 'store'])->name('system.roles.store');
    Route::delete('/system/roles/{role:slug}', [RoleController::class, 'destroy'])->name('system.roles.destroy');
    Route::get('/system/roles/{role:slug}/edit', [RoleController::class, 'edit'])->name('system.roles.edit');
    Route::put('/system/roles/{role:slug}', [RoleController::class, 'update'])->name('system.roles.update');

    Route::get('/system/users', [UserController::class, 'index'])->name('system.users.index');
    Route::get('/system/users/create', [UserController::class, 'create'])->name('system.users.create');
    Route::post('/system/users', [UserController::class, 'store'])->name('system.users.store');
    Route::get('/system/users/{user:public_id}/edit', [UserController::class, 'edit'])->name('system.users.edit');
    Route::put('/system/users/{user:public_id}', [UserController::class, 'update'])->name('system.users.update');
    Route::delete('/system/users/{user:public_id}', [UserController::class, 'archive'])->name('system.users.archive');
    Route::patch('/system/users/{user:public_id}/restore', [UserController::class, 'restore'])->withTrashed()->name('system.users.restore');
    Route::patch('/system/users/{user:public_id}/toggle-status', [UserController::class, 'toggleStatus'])->name('system.users.toggle-status');
    Route::post('/system/users/{user:public_id}/reset-password', [UserController::class, 'resetPassword'])->name('system.users.reset-password');
});
