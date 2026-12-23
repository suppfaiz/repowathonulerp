<?php

namespace App\Modules\WebsiteCms\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\WebsiteCms\Models\CmsGalleryItem;
use App\Modules\WebsiteCms\Models\CmsPage;
use App\Modules\WebsiteCms\Models\CmsPost;
use App\Modules\WebsiteCms\Services\Concerns\ChecksConcurrency;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Manages CMS page sections, posts, gallery items, verified image uploads, concurrency, and audit trails.
 */
class CmsContentService
{
    use ChecksConcurrency;

    public function __construct(
        private readonly PrivateStorageService $privateStorage,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePage(CmsPage $page, array $data, User $actor, ?UploadedFile $featuredImage = null): CmsPage
    {
        $newImagePath = $featuredImage ? $this->storeCmsImageSafely($featuredImage, 'featured_image') : null;

        try {
            $oldToDelete = null;

            $updated = DB::transaction(function () use ($page, $data, $actor, $newImagePath, &$oldToDelete): CmsPage {
                /** @var CmsPage $locked */
                $locked = CmsPage::query()->whereKey($page->id)->lockForUpdate()->firstOrFail();

                $this->assertFreshTimestamp($locked, $data['expected_updated_at'] ?? null, 'Halaman CMS');

                $oldStatus = $locked->status;
                if ($newImagePath !== null) {
                    $oldToDelete = $locked->featured_image_path;
                }

                $locked->update([
                    'title' => trim((string) $data['title']),
                    'subtitle' => isset($data['subtitle']) ? trim((string) $data['subtitle']) : null,
                    'summary' => isset($data['summary']) ? trim((string) $data['summary']) : null,
                    'content' => (string) $data['content'],
                    'meta_title' => isset($data['meta_title']) ? trim((string) $data['meta_title']) : null,
                    'meta_description' => isset($data['meta_description']) ? trim((string) $data['meta_description']) : null,
                    'status' => (string) $data['status'],
                    'published_at' => $data['status'] === CmsPage::STATUS_PUBLISHED ? ($locked->published_at ?? now()) : null,
                    'featured_image_path' => $newImagePath ?? $locked->featured_image_path,
                    'updated_by' => $actor->id,
                ]);

                $this->auditLogService->record(
                    event: 'cms_page.updated',
                    module: 'website-cms',
                    description: "Memperbarui konten website [{$locked->section_key}] ({$locked->title})",
                    actor: $actor,
                    auditableType: CmsPage::class,
                    auditableId: (string) $locked->id,
                    oldValues: ['status' => $oldStatus],
                    newValues: ['status' => $locked->status, 'title' => $locked->title],
                );

                return $locked->fresh();
            });

            if ($oldToDelete) {
                $this->privateStorage->deleteIfExists($oldToDelete);
            }

            return $updated;
        } catch (\Throwable $e) {
            $this->privateStorage->deleteIfExists($newImagePath);
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPost(array $data, User $actor, ?UploadedFile $coverImage = null): CmsPost
    {
        $imagePath = $coverImage ? $this->storeCmsImageSafely($coverImage, 'cover_image') : null;

        try {
            return DB::transaction(function () use ($data, $actor, $imagePath): CmsPost {
                $slug = $this->resolveUniquePostSlug($data['slug'] ?? null, (string) $data['title']);
                $status = (string) $data['status'];

                $post = CmsPost::query()->create([
                    'type' => (string) $data['type'],
                    'slug' => $slug,
                    'title' => trim((string) $data['title']),
                    'category' => isset($data['category']) ? trim((string) $data['category']) : null,
                    'summary' => isset($data['summary']) ? trim((string) $data['summary']) : null,
                    'content' => (string) $data['content'],
                    'cover_image_path' => $imagePath,
                    'meta_title' => isset($data['meta_title']) ? trim((string) $data['meta_title']) : null,
                    'meta_description' => isset($data['meta_description']) ? trim((string) $data['meta_description']) : null,
                    'is_featured' => (bool) ($data['is_featured'] ?? false),
                    'status' => $status,
                    'published_at' => $status === CmsPost::STATUS_PUBLISHED ? ($data['published_at'] ?? now()) : ($data['published_at'] ?? null),
                    'author_id' => $actor->id,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $this->auditLogService->record(
                    event: 'cms_post.created',
                    module: 'website-cms',
                    description: "Membuat {$post->type} '{$post->title}' ({$post->status})",
                    actor: $actor,
                    auditableType: CmsPost::class,
                    auditableId: (string) $post->id,
                    newValues: $post->only(['type', 'slug', 'status', 'is_featured']),
                );

                return $post;
            });
        } catch (\Throwable $e) {
            $this->privateStorage->deleteIfExists($imagePath);
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePost(CmsPost $post, array $data, User $actor, ?UploadedFile $coverImage = null): CmsPost
    {
        $newImagePath = $coverImage ? $this->storeCmsImageSafely($coverImage, 'cover_image') : null;

        try {
            $oldToDelete = null;

            $updated = DB::transaction(function () use ($post, $data, $actor, $newImagePath, &$oldToDelete): CmsPost {
                /** @var CmsPost $locked */
                $locked = CmsPost::query()->whereKey($post->id)->lockForUpdate()->firstOrFail();

                $this->assertFreshTimestamp($locked, $data['expected_updated_at'] ?? null, 'Artikel/Pengumuman');

                if ($newImagePath !== null) {
                    $oldToDelete = $locked->cover_image_path;
                }

                $status = (string) $data['status'];
                $slug = ! empty($data['slug'])
                    ? $this->resolveUniquePostSlug((string) $data['slug'], (string) $data['title'], $locked->id)
                    : $locked->slug;

                $locked->update([
                    'type' => (string) $data['type'],
                    'slug' => $slug,
                    'title' => trim((string) $data['title']),
                    'category' => isset($data['category']) ? trim((string) $data['category']) : null,
                    'summary' => isset($data['summary']) ? trim((string) $data['summary']) : null,
                    'content' => (string) $data['content'],
                    'cover_image_path' => $newImagePath ?? $locked->cover_image_path,
                    'meta_title' => isset($data['meta_title']) ? trim((string) $data['meta_title']) : null,
                    'meta_description' => isset($data['meta_description']) ? trim((string) $data['meta_description']) : null,
                    'is_featured' => (bool) ($data['is_featured'] ?? false),
                    'status' => $status,
                    'published_at' => $status === CmsPost::STATUS_PUBLISHED ? ($data['published_at'] ?? $locked->published_at ?? now()) : ($data['published_at'] ?? $locked->published_at),
                    'updated_by' => $actor->id,
                ]);

                $this->auditLogService->record(
                    event: 'cms_post.updated',
                    module: 'website-cms',
                    description: "Memperbarui {$locked->type} '{$locked->title}' ({$locked->status})",
                    actor: $actor,
                    auditableType: CmsPost::class,
                    auditableId: (string) $locked->id,
                    newValues: $locked->only(['type', 'slug', 'status', 'is_featured']),
                );

                return $locked->fresh();
            });

            if ($oldToDelete) {
                $this->privateStorage->deleteIfExists($oldToDelete);
            }

            return $updated;
        } catch (\Throwable $e) {
            $this->privateStorage->deleteIfExists($newImagePath);
            throw $e;
        }
    }

    public function deletePost(CmsPost $post, User $actor): void
    {
        DB::transaction(function () use ($post, $actor): void {
            /** @var CmsPost $locked */
            $locked = CmsPost::query()->whereKey($post->id)->lockForUpdate()->firstOrFail();
            $locked->update(['updated_by' => $actor->id]);
            $locked->delete();

            $this->auditLogService->record(
                event: 'cms_post.deleted',
                module: 'website-cms',
                description: "Mengarsipkan/menghapus {$locked->type} '{$locked->title}'",
                actor: $actor,
                auditableType: CmsPost::class,
                auditableId: (string) $locked->id,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createGalleryItem(array $data, User $actor, UploadedFile $image): CmsGalleryItem
    {
        $imagePath = $this->storeCmsImageSafely($image, 'image');

        try {
            return DB::transaction(function () use ($data, $actor, $imagePath): CmsGalleryItem {
                $status = (string) $data['status'];

                $item = CmsGalleryItem::query()->create([
                    'title' => trim((string) $data['title']),
                    'category' => isset($data['category']) ? trim((string) $data['category']) : null,
                    'caption' => isset($data['caption']) ? trim((string) $data['caption']) : null,
                    'image_path' => $imagePath,
                    'sort_order' => (int) ($data['sort_order'] ?? 1),
                    'status' => $status,
                    'published_at' => $status === CmsGalleryItem::STATUS_PUBLISHED ? now() : null,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $this->auditLogService->record(
                    event: 'cms_gallery.created',
                    module: 'website-cms',
                    description: "Menambahkan foto galeri '{$item->title}' ({$item->status})",
                    actor: $actor,
                    auditableType: CmsGalleryItem::class,
                    auditableId: (string) $item->id,
                );

                return $item;
            });
        } catch (\Throwable $e) {
            $this->privateStorage->deleteIfExists($imagePath);
            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateGalleryItem(CmsGalleryItem $item, array $data, User $actor, ?UploadedFile $image = null): CmsGalleryItem
    {
        $newPath = $image ? $this->storeCmsImageSafely($image, 'image') : null;

        try {
            $oldToDelete = null;

            $updated = DB::transaction(function () use ($item, $data, $actor, $newPath, &$oldToDelete): CmsGalleryItem {
                /** @var CmsGalleryItem $locked */
                $locked = CmsGalleryItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
                $this->assertFreshTimestamp($locked, $data['expected_updated_at'] ?? null, 'Item galeri');

                if ($newPath !== null) {
                    $oldToDelete = $locked->image_path;
                }

                $status = (string) $data['status'];

                $locked->update([
                    'title' => trim((string) $data['title']),
                    'category' => isset($data['category']) ? trim((string) $data['category']) : null,
                    'caption' => isset($data['caption']) ? trim((string) $data['caption']) : null,
                    'image_path' => $newPath ?? $locked->image_path,
                    'sort_order' => (int) ($data['sort_order'] ?? $locked->sort_order),
                    'status' => $status,
                    'published_at' => $status === CmsGalleryItem::STATUS_PUBLISHED ? ($locked->published_at ?? now()) : null,
                    'updated_by' => $actor->id,
                ]);

                $this->auditLogService->record(
                    event: 'cms_gallery.updated',
                    module: 'website-cms',
                    description: "Memperbarui foto galeri '{$locked->title}'",
                    actor: $actor,
                    auditableType: CmsGalleryItem::class,
                    auditableId: (string) $locked->id,
                );

                return $locked->fresh();
            });

            if ($oldToDelete) {
                $this->privateStorage->deleteIfExists($oldToDelete);
            }

            return $updated;
        } catch (\Throwable $e) {
            $this->privateStorage->deleteIfExists($newPath);
            throw $e;
        }
    }

    public function deleteGalleryItem(CmsGalleryItem $item, User $actor): void
    {
        DB::transaction(function () use ($item, $actor): void {
            /** @var CmsGalleryItem $locked */
            $locked = CmsGalleryItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $locked->update(['updated_by' => $actor->id]);
            $locked->delete();

            $this->auditLogService->record(
                event: 'cms_gallery.deleted',
                module: 'website-cms',
                description: "Menghapus item galeri '{$locked->title}'",
                actor: $actor,
                auditableType: CmsGalleryItem::class,
                auditableId: (string) $locked->id,
            );
        });
    }

    private function storeCmsImageSafely(UploadedFile $file, string $field): string
    {
        try {
            return $this->privateStorage->storePrivatePhoto($file, 'cms/media', 'cms', 3072);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([$field => $e->getMessage()]);
        }
    }

    private function resolveUniquePostSlug(?string $customSlug, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($customSlug ?: $title) ?: 'artikel-'.Str::lower(Str::random(6));
        $candidate = Str::limit($base, 145, '');
        $counter = 1;

        while (CmsPost::withTrashed()
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $candidate)
            ->exists()) {
            $candidate = Str::limit($base, 138, '').'-'.$counter;
            $counter++;
        }

        return $candidate;
    }
}
