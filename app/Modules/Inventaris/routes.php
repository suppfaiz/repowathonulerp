<?php

use App\Modules\Inventaris\Http\Controllers\AssetController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change', 'can:view-asset-register'])
    ->prefix('master-data/aset')->name('assets.')->controller(AssetController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/aktifkan', 'activate')->middleware('throttle:5,1,asset-setup')->name('activate');
        Route::get('/ekspor', 'export')->name('export');
        Route::middleware('can:assets.manage')->group(function (): void {
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{asset}/ubah', 'edit')->name('edit');
            Route::put('/{asset}', 'update')->name('update');
            Route::patch('/{asset}/arsip', 'archive')->name('archive');
            Route::patch('/{asset}/pulihkan', 'restore')->name('restore');
        });
        Route::get('/{asset}', 'show')->whereUlid('asset')->name('show');
    });
