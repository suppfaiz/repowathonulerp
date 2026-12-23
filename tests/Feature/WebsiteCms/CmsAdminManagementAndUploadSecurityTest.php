<?php

namespace Tests\Feature\WebsiteCms;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\WebsiteCms\Models\CmsGalleryItem;
use App\Modules\WebsiteCms\Models\CmsPage;
use App\Modules\WebsiteCms\Models\CmsPost;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WebsiteAndPpdbPermissionSeeder;
use Database\Seeders\WebsiteCmsBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsAdminManagementAndUploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $pondokAdmin;

    private User $teacherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(WebsiteAndPpdbPermissionSeeder::class);
        $this->seed(WebsiteCmsBaselineSeeder::class);

        $adminRole = Role::query()->where('slug', 'administrator-pondok')->firstOrFail();
        $this->pondokAdmin = User::factory()->create(['is_active' => true]);
        $this->pondokAdmin->roles()->attach($adminRole->id);

        $teacherRole = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $this->teacherUser = User::factory()->create(['is_active' => true]);
        $this->teacherUser->roles()->attach($teacherRole->id);
    }

    public function test_unauthorized_roles_cannot_access_cms_admin_panels(): void
    {
        $this->actingAs($this->teacherUser)->get(route('cms.admin.pages.index'))->assertForbidden();
        $this->actingAs($this->teacherUser)->get(route('cms.admin.posts.index'))->assertForbidden();
        $this->actingAs($this->teacherUser)->get(route('cms.admin.gallery.index'))->assertForbidden();
    }

    public function test_cms_admin_can_update_page_publish_post_with_verified_image_and_enforce_concurrency(): void
    {
        Storage::fake('local');

        $page = CmsPage::query()->where('section_key', 'profil')->firstOrFail();
        $staleTs = $page->updated_at->subMinute()->toIso8601String();

        // Stale expected_updated_at rejected
        $this->actingAs($this->pondokAdmin)
            ->from(route('cms.admin.pages.index'))
            ->put(route('cms.admin.pages.update', $page), [
                'title' => 'Profil Stale',
                'content' => '<p>Test</p>',
                'status' => 'published',
                'expected_updated_at' => $staleTs,
            ])
            ->assertSessionHasErrors('expected_updated_at');

        // Fresh update succeeds with audit log
        $this->actingAs($this->pondokAdmin)
            ->put(route('cms.admin.pages.update', $page), [
                'title' => 'Profil Pesantren Terpadu',
                'subtitle' => 'Subjudul Baru',
                'summary' => 'Ringkasan diperbarui',
                'content' => '<p>Konten profil terbaru.</p>',
                'meta_title' => 'SEO Profil Baru',
                'meta_description' => 'Deskripsi SEO baru.',
                'status' => 'published',
                'expected_updated_at' => $page->updated_at->toIso8601String(),
            ])
            ->assertRedirect(route('cms.admin.pages.index'));

        $this->get('/profil')->assertOk()->assertSee('Profil Pesantren Terpadu');
        $this->assertDatabaseHas('audit_logs', ['event' => 'cms_page.updated', 'module' => 'website-cms']);

        // Valid post & gallery image upload streams cleanly via /cms-media/*
        $validPng = UploadedFile::fake()->image('kegiatan.png', 400, 300);
        $this->actingAs($this->pondokAdmin)
            ->post(route('cms.admin.gallery.store'), [
                'title' => 'Pengajian Kitab',
                'category' => 'Kegiatan',
                'status' => 'published',
                'image' => $validPng,
            ])
            ->assertRedirect(route('cms.admin.gallery.index'));

        $galleryItem = CmsGalleryItem::query()->firstOrFail();
        Storage::disk('local')->assertExists($galleryItem->image_path);

        $this->get(route('cms.public.media', ['path' => $galleryItem->image_path]))->assertOk();
        $this->get(route('cms.public.media', ['path' => 'ppdb/documents/secret.pdf']))->assertNotFound();
    }

    public function test_disguised_php_payload_uploaded_to_cms_is_rejected_before_storage(): void
    {
        Storage::fake('local');

        $spoofed = UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]); ?>');

        $this->actingAs($this->pondokAdmin)
            ->from(route('cms.admin.posts.index'))
            ->post(route('cms.admin.posts.store'), [
                'type' => CmsPost::TYPE_NEWS,
                'title' => 'Artikel Upload Berbahaya',
                'content' => '<p>Konten</p>',
                'status' => CmsPost::STATUS_PUBLISHED,
                'cover_image' => $spoofed,
            ])
            ->assertSessionHasErrors('cover_image');

        $this->assertDatabaseMissing('cms_posts', ['title' => 'Artikel Upload Berbahaya']);
        $this->assertSame([], Storage::disk('local')->allFiles('cms/media'));
    }
}
