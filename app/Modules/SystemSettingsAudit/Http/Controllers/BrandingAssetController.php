<?php

namespace App\Modules\SystemSettingsAudit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandingAssetController extends Controller
{
    public function __construct(
        private readonly SettingService $settingService,
        private readonly PrivateStorageService $privateStorageService,
    ) {
    }

    // A separate cPanel document root may still contain only the previous logo.
    public function emblem(): BinaryFileResponse
    {
        return response()->file(base_path('public/images/pesantren/wathonul-quran.png'), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(string $asset): StreamedResponse
    {
        $key = match ($asset) {
            'logo' => 'branding.logo_path',
            'favicon' => 'branding.favicon_path',
            default => abort(404),
        };

        $path = $this->settingService->get($key);
        if (! is_string($path) || $path === '') {
            abort(404);
        }

        return $this->privateStorageService->streamPrivateFile($path, null, [
            'Cache-Control' => 'public, no-cache',
        ]);
    }
}
