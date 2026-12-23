<?php

namespace App\Modules\WebsiteCms\Services;

use App\Modules\PpdbOnline\Services\PpdbPublicRegistrationService;
use App\Modules\WebsiteCms\Models\CmsGalleryItem;
use App\Modules\WebsiteCms\Models\CmsPage;
use App\Modules\WebsiteCms\Models\CmsPost;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Read-only query service powering SEO-friendly public Pondokan web pages with published-only isolation.
 */
class PublicWebsiteService
{
    public function __construct(
        private readonly PpdbPublicRegistrationService $registrationService,
    ) {
    }

    /**
     * @return Collection<string, CmsPage>
     */
    public function publishedPagesMap(): Collection
    {
        return CmsPage::query()
            ->published()
            ->orderBy('sort_order')
            ->get()
            ->keyBy('section_key');
    }

    /**
     * @return array<string, mixed>
     */
    public function homeData(): array
    {
        $pages = $this->publishedPagesMap();

        $featuredNews = CmsPost::query()
            ->published()
            ->where('type', CmsPost::TYPE_NEWS)
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        $announcements = CmsPost::query()
            ->published()
            ->where('type', CmsPost::TYPE_ANNOUNCEMENT)
            ->orderByDesc('published_at')
            ->limit(4)
            ->get();

        $galleryItems = CmsGalleryItem::query()
            ->published()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return [
            ...$this->registrationService->registrationOverview(),
            'pages' => $pages,
            'featuredNews' => $featuredNews,
            'announcements' => $announcements,
            'galleryItems' => $galleryItems,
        ];
    }

    public function paginatedPosts(string $type, ?string $category = null): LengthAwarePaginator
    {
        return CmsPost::query()
            ->published()
            ->where('type', $type)
            ->when($category !== null && $category !== '', fn ($q) => $q->where('category', $category))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();
    }

    public function paginatedGallery(?string $category = null): LengthAwarePaginator
    {
        return CmsGalleryItem::query()
            ->published()
            ->when($category !== null && $category !== '', fn ($q) => $q->where('category', $category))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();
    }

    /**
     * @return list<array{loc: string, lastmod: string}>
     */
    public function sitemapEntries(): array
    {
        $staticUrls = [
            url('/'),
            url('/profil'),
            url('/program'),
            url('/fasilitas'),
            url('/berita'),
            url('/pengumuman'),
            url('/galeri'),
            url('/kontak'),
            url('/ppdb'),
        ];

        $entries = [];
        foreach ($staticUrls as $loc) {
            $entries[] = [
                'loc' => $loc,
                'lastmod' => now()->toAtomString(),
            ];
        }

        $posts = CmsPost::query()
            ->published()
            ->where('type', CmsPost::TYPE_NEWS)
            ->orderByDesc('published_at')
            ->limit(100)
            ->get();

        foreach ($posts as $post) {
            $entries[] = [
                'loc' => route('cms.public.posts.show', $post->slug),
                'lastmod' => ($post->updated_at ?? $post->published_at ?? now())->toAtomString(),
            ];
        }

        return $entries;
    }
}
