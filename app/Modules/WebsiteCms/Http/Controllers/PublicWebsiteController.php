<?php

namespace App\Modules\WebsiteCms\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\WebsiteCms\Models\CmsPost;
use App\Modules\WebsiteCms\Services\ChatSchema;
use App\Modules\WebsiteCms\Services\PublicWebsiteService;
use App\Modules\WebsiteCms\Services\WebsiteChat;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Serves lightweight SEO-ready public pondok web pages using published CMS records only.
 */
class PublicWebsiteController extends Controller
{
    public function __construct(
        private readonly PublicWebsiteService $publicWebsiteService,
    ) {
    }

    public function home(): View
    {
        WebsiteChat::scheduleCleanup();

        return view('modules.website-cms.public.home', [
            ...$this->publicWebsiteService->homeData(),
            'chatReady' => ChatSchema::ready(),
        ]);
    }

    public function profile(): View
    {
        return view('modules.website-cms.public.profile', [
            'pages' => $this->publicWebsiteService->publishedPagesMap(),
        ]);
    }

    public function programs(): View
    {
        $pages = $this->publicWebsiteService->publishedPagesMap();

        return view('modules.website-cms.public.programs', [
            'programPage' => $pages->get('program-pendidikan'),
        ]);
    }

    public function facilities(): View
    {
        $pages = $this->publicWebsiteService->publishedPagesMap();

        return view('modules.website-cms.public.facilities', [
            'facilityPage' => $pages->get('fasilitas'),
        ]);
    }

    public function postsIndex(Request $request): View
    {
        $category = $request->string('kategori')->toString();

        return view('modules.website-cms.public.posts.index', [
            'posts' => $this->publicWebsiteService->paginatedPosts(CmsPost::TYPE_NEWS, $category),
            'selectedCategory' => $category,
        ]);
    }

    public function postShow(CmsPost $cmsPost): View
    {
        abort_unless($cmsPost->isPublished(), 404);

        return view('modules.website-cms.public.posts.show', [
            'post' => $cmsPost->loadMissing('author'),
        ]);
    }

    public function announcements(): View
    {
        return view('modules.website-cms.public.announcements', [
            'announcements' => $this->publicWebsiteService->paginatedPosts(CmsPost::TYPE_ANNOUNCEMENT),
        ]);
    }

    public function gallery(Request $request): View
    {
        $category = $request->string('kategori')->toString();

        return view('modules.website-cms.public.gallery', [
            'items' => $this->publicWebsiteService->paginatedGallery($category),
            'selectedCategory' => $category,
        ]);
    }

    public function contact(): View
    {
        $pages = $this->publicWebsiteService->publishedPagesMap();

        return view('modules.website-cms.public.contact', [
            'contactPage' => $pages->get('kontak-lokasi'),
        ]);
    }

    public function sitemap(): Response
    {
        $xml = view('modules.website-cms.public.sitemap', [
            'entries' => $this->publicWebsiteService->sitemapEntries(),
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
