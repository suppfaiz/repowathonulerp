<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // On split cPanel installs the document root can contain an older Vite manifest.
        // Use the release manifest and let the asset route serve missing hashed files.
        if (public_path() !== base_path('public') && is_file(base_path('public/build/manifest.json'))) {
            $this->app->usePublicPath(base_path('public'));
        }
    }
}
