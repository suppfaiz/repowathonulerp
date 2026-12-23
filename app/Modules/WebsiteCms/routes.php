<?php

use App\Modules\WebsiteCms\Http\Controllers\CmsGalleryAdminController;
use App\Modules\WebsiteCms\Http\Controllers\CmsMediaController;
use App\Modules\WebsiteCms\Http\Controllers\CmsPageAdminController;
use App\Modules\WebsiteCms\Http\Controllers\CmsPostAdminController;
use App\Modules\WebsiteCms\Http\Controllers\PublicWebsiteController;
use Illuminate\Support\Facades\Route;

// Public SEO-friendly Website CMS routes
Route::get('/', [PublicWebsiteController::class, 'home'])->name('home');
Route::get('/profil', [PublicWebsiteController::class, 'profile'])->name('cms.public.profile');
Route::get('/program', [PublicWebsiteController::class, 'programs'])->name('cms.public.programs');
Route::get('/fasilitas', [PublicWebsiteController::class, 'facilities'])->name('cms.public.facilities');
Route::get('/berita', [PublicWebsiteController::class, 'postsIndex'])->name('cms.public.posts.index');
Route::get('/berita/{cmsPost:slug}', [PublicWebsiteController::class, 'postShow'])->name('cms.public.posts.show');
Route::get('/pengumuman', [PublicWebsiteController::class, 'announcements'])->name('cms.public.announcements');
Route::get('/galeri', [PublicWebsiteController::class, 'gallery'])->name('cms.public.gallery');
Route::get('/kontak', [PublicWebsiteController::class, 'contact'])->name('cms.public.contact');
Route::get('/sitemap.xml', [PublicWebsiteController::class, 'sitemap'])->name('cms.public.sitemap');
Route::get('/cms-media/{path}', [CmsMediaController::class, 'show'])
    ->where('path', '.*')
    ->name('cms.public.media');

// Admin Website CMS routes
Route::middleware(['auth', 'verified.active', 'mfa.verified', 'force.password.change'])
    ->prefix('admin/cms')
    ->name('cms.admin.')
    ->group(function (): void {
        Route::get('/pages', [CmsPageAdminController::class, 'index'])->name('pages.index');
        Route::put('/pages/{cmsPage:public_id}', [CmsPageAdminController::class, 'update'])->name('pages.update');

        Route::get('/posts', [CmsPostAdminController::class, 'index'])->name('posts.index');
        Route::post('/posts', [CmsPostAdminController::class, 'store'])->name('posts.store');
        Route::put('/posts/{cmsPost:public_id}', [CmsPostAdminController::class, 'update'])->name('posts.update');
        Route::delete('/posts/{cmsPost:public_id}', [CmsPostAdminController::class, 'destroy'])->name('posts.destroy');

        Route::get('/gallery', [CmsGalleryAdminController::class, 'index'])->name('gallery.index');
        Route::post('/gallery', [CmsGalleryAdminController::class, 'store'])->name('gallery.store');
        Route::put('/gallery/{cmsGalleryItem:public_id}', [CmsGalleryAdminController::class, 'update'])->name('gallery.update');
        Route::delete('/gallery/{cmsGalleryItem:public_id}', [CmsGalleryAdminController::class, 'destroy'])->name('gallery.destroy');
    });
