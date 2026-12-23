<?php

namespace App\Modules\WebsiteCms\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams MIME-verified public CMS media images cleanly on cPanel without storage symlinks.
 */
class CmsMediaController extends Controller
{
    public function __construct(
        private readonly PrivateStorageService $privateStorage,
    ) {
    }

    public function show(string $path): StreamedResponse
    {
        $cleanPath = ltrim($path, '/');

        if ($cleanPath === '' || str_contains($cleanPath, '..') || str_contains($cleanPath, '\\') || ! str_starts_with($cleanPath, 'cms/media/')) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($cleanPath)) {
            abort(404);
        }

        return $this->privateStorage->streamPrivateFile($cleanPath, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
