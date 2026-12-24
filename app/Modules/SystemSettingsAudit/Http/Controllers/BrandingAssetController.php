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

    public function buildAsset(string $file): BinaryFileResponse
    {
        $manifest = base_path('public/build/manifest.json');
        abort_unless(is_file($manifest), 404);
        $entries = json_decode(file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR);
        abort_unless(in_array('assets/'.$file, array_column($entries, 'file'), true), 404);
        $type = match (pathinfo($file, PATHINFO_EXTENSION)) {
            'css' => 'text/css',
            'js' => 'text/javascript',
            'svg' => 'image/svg+xml',
            'woff2' => 'font/woff2',
            default => abort(404),
        };

        return response()->file(base_path('public/build/assets/'.$file), [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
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
        if (! is_string($path) || ! str_starts_with($path, 'branding/')) {
            abort(404);
        }

        return $this->privateStorageService->streamPrivateFile($path, null, [
            'Cache-Control' => 'public, no-cache',
        ]);
    }
}
