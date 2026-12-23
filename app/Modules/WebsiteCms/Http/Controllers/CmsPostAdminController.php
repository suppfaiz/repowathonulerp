<?php

namespace App\Modules\WebsiteCms\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WebsiteCms\Http\Requests\StoreCmsPostRequest;
use App\Modules\WebsiteCms\Models\CmsPost;
use App\Modules\WebsiteCms\Services\CmsContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Manages news articles and official pondok announcements in the CMS admin panel.
 */
class CmsPostAdminController extends Controller
{
    public function __construct(
        private readonly CmsContentService $cmsContentService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CmsPost::class);

        $typeFilter = $request->string('type')->toString();
        $statusFilter = $request->string('status')->toString();

        $posts = CmsPost::query()
            ->with('author')
            ->when($typeFilter !== '', fn ($q) => $q->where('type', $typeFilter))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('modules.website-cms.admin.posts.index', [
            'posts' => $posts,
            'types' => CmsPost::TYPES,
            'statuses' => CmsPost::STATUSES,
            'typeFilter' => $typeFilter,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function store(StoreCmsPostRequest $request): RedirectResponse
    {
        $post = $this->cmsContentService->createPost(
            $request->validated(),
            $request->user(),
            $request->file('cover_image'),
        );

        return redirect()
            ->route('cms.admin.posts.index')
            ->with('status', "Publikasi '{$post->title}' berhasil disimpan.");
    }

    public function update(StoreCmsPostRequest $request, CmsPost $cmsPost): RedirectResponse
    {
        $updated = $this->cmsContentService->updatePost(
            $cmsPost,
            $request->validated(),
            $request->user(),
            $request->file('cover_image'),
        );

        return redirect()
            ->route('cms.admin.posts.index')
            ->with('status', "Publikasi '{$updated->title}' berhasil diperbarui.");
    }

    public function destroy(Request $request, CmsPost $cmsPost): RedirectResponse
    {
        Gate::authorize('manage', $cmsPost);

        $this->cmsContentService->deletePost($cmsPost, $request->user());

        return redirect()
            ->route('cms.admin.posts.index')
            ->with('status', 'Publikasi berhasil diarsipkan/dihapus.');
    }
}
