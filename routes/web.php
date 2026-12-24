<?php

use App\Modules\SystemSettingsAudit\Http\Controllers\BrandingAssetController;
use Illuminate\Support\Facades\Route;

// Apache serves existing files directly. Only a split document root needs this fallback.
Route::get('/build/assets/{file}', [BrandingAssetController::class, 'buildAsset'])
    ->where('file', '[a-zA-Z0-9_-]+\.(css|js|svg|woff2)')
    ->withoutMiddleware('web');
