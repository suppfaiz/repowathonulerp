<?php

namespace App\Modules\WebsiteCms;

use App\Modules\CoreSystem\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Registers WebsiteCms policies and public/admin website CMS routes.
 */
class WebsiteCmsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('manage-website-chat', fn (User $user): bool =>
            $user->hasAnyRole(['super-administrator', 'administrator-pondok']) && $user->can('cms.pages.manage'));

        $policies = [
            \App\Modules\WebsiteCms\Models\CmsPage::class => \App\Modules\WebsiteCms\Policies\CmsPagePolicy::class,
            \App\Modules\WebsiteCms\Models\CmsPost::class => \App\Modules\WebsiteCms\Policies\CmsPostPolicy::class,
            \App\Modules\WebsiteCms\Models\CmsGalleryItem::class => \App\Modules\WebsiteCms\Policies\CmsGalleryItemPolicy::class,
        ];

        foreach ($policies as $model => $policy) {
            if (class_exists($model) && class_exists($policy)) {
                Gate::policy($model, $policy);
            }
        }

        if (file_exists(__DIR__.'/routes.php')) {
            Route::middleware('web')->group(__DIR__.'/routes.php');
        }
    }
}
