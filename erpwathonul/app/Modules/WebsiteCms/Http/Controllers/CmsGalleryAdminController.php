<?php

namespace App\Modules\WebsiteCms\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WebsiteCms\Http\Requests\StoreCmsGalleryItemRequest;
use App\Modules\WebsiteCms\Models\CmsGalleryItem;
use App\Modules\WebsiteCms\Services\CmsContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manages public pondok photo gallery uploads and captions in the CMS admin panel.
 */
class CmsGalleryAdminController extends Controller
{
    public function __construct(
        private readonly CmsContentService $cmsContentService,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', CmsGalleryItem::class);

        $items = CmsGalleryItem::query()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(12);

        return view('modules.website-cms.admin.gallery.index', [
            'items' => $items,
        ]);
    }

    public function store(StoreCmsGalleryItemRequest $request): RedirectResponse
    {
        $item = $this->cmsContentService->createGalleryItem(
            $request->validated(),
            $request->user(),
            $request->file('image'),
        );

        return redirect()
            ->route('cms.admin.gallery.index')
            ->with('status', "Foto galeri '{$item->title}' berhasil diunggah.");
    }

    public function update(StoreCmsGalleryItemRequest $request, CmsGalleryItem $cmsGalleryItem): RedirectResponse
    {
        $updated = $this->cmsContentService->updateGalleryItem(
            $cmsGalleryItem,
            $request->validated(),
            $request->user(),
            $request->file('image'),
        );

        return redirect()
            ->route('cms.admin.gallery.index')
            ->with('status', "Foto galeri '{$updated->title}' berhasil diperbarui.");
    }

    public function destroy(Request $request, CmsGalleryItem $cmsGalleryItem): RedirectResponse
    {
        Gate::authorize('manage', $cmsGalleryItem);

        $this->cmsContentService->deleteGalleryItem($cmsGalleryItem, $request->user());

        return redirect()
            ->route('cms.admin.gallery.index')
            ->with('status', 'Item galeri berhasil dihapus.');
    }
}
