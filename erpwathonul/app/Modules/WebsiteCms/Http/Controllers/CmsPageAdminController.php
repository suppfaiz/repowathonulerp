<?php

namespace App\Modules\WebsiteCms\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WebsiteCms\Http\Requests\UpdateCmsPageRequest;
use App\Modules\WebsiteCms\Models\CmsPage;
use App\Modules\WebsiteCms\Services\CmsContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manages pondok website profile and informational sections in the CMS admin panel.
 */
class CmsPageAdminController extends Controller
{
    public function __construct(
        private readonly CmsContentService $cmsContentService,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', CmsPage::class);

        $pages = CmsPage::query()->orderBy('sort_order')->orderBy('id')->get();

        return view('modules.website-cms.admin.pages.index', [
            'pages' => $pages,
        ]);
    }

    public function update(UpdateCmsPageRequest $request, CmsPage $cmsPage): RedirectResponse
    {
        $updated = $this->cmsContentService->updatePage(
            $cmsPage,
            $request->validated(),
            $request->user(),
            $request->file('featured_image'),
        );

        return redirect()
            ->route('cms.admin.pages.index')
            ->with('status', "Konten bagian '{$updated->title}' berhasil diperbarui.");
    }
}
