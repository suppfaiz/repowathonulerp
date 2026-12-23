<?php

namespace App\Modules\SystemSettingsAudit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandingAssetController extends Controller
{
    public function __construct(
        private readonly SettingService $settingService,
        private readonly PrivateStorageService $privateStorageService,
    ) {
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
