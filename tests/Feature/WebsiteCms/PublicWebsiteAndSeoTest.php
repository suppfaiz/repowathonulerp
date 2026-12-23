<?php

namespace Tests\Feature\WebsiteCms;

use App\Modules\CoreSystem\Models\User;
use App\Modules\WebsiteCms\Models\CmsPost;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\EducationUnitSeeder;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\PpdbBaselineSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WebsiteAndPpdbPermissionSeeder;
use Database\Seeders\WebsiteCmsBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicWebsiteAndSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(MasterDataPermissionSeeder::class);
        $this->seed(PondokSettingSeeder::class);
        $this->seed(EducationUnitSeeder::class);
        $this->seed(AcademicPermissionSeeder::class);
        $this->seed(AcademicBaselineSeeder::class);
        $this->seed(WebsiteAndPpdbPermissionSeeder::class);
        $this->seed(WebsiteCmsBaselineSeeder::class);
        $this->seed(PpdbBaselineSeeder::class);
    }

    public function test_public_website_pages_and_sitemap_render_seo_metadata_and_published_content(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('PPDB Online')
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('Semarak Kajian Kitab Kuning');

        $this->get('/profil')->assertOk()->assertSee('Sejarah Berdiri Pesantren')->assertSee('Visi &amp; Misi', false);
        $this->get('/program')->assertOk()->assertSee('Program Pendidikan');
        $this->get('/fasilitas')->assertOk()->assertSee('Fasilitas Pesantren');
        $this->get('/berita')->assertOk()->assertSee('Semarak Kajian Kitab Kuning');
        $this->get('/pengumuman')->assertOk()->assertSee('Pembukaan Penerimaan Santri Baru');
        $this->get('/galeri')->assertOk();
        $this->get('/kontak')->assertOk()->assertSee('Kontak &amp; Lokasi', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('semarak-kajian-kitab-dan-wisuda-tahfidz-pondok');
    }

    public function test_public_navigation_stays_separate_from_erp_for_visitors_and_signed_in_users(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('autocomplete="current-password"', false);

        foreach ([null, User::factory()->create()] as $user) {
            if ($user) {
                $this->actingAs($user);
            }
            $this->get('/')
                ->assertOk()
                ->assertSee(route('ppdb.public.landing'))
                ->assertDontSee('Portal ERP')
                ->assertDontSee('Dashboard ERP')
                ->assertDontSee(route('login'))
                ->assertDontSee(route('dashboard'));
        }
    }

    public function test_draft_and_archived_posts_are_hidden_from_public_and_return_404_by_slug(): void
    {
        $draft = CmsPost::create([
            'type' => CmsPost::TYPE_NEWS,
            'slug' => 'artikel-internal-rahasia-draf',
            'title' => 'Artikel Rahasia Draf',
            'summary' => 'Belum terbit.',
            'content' => '<p>Konten internal</p>',
            'status' => CmsPost::STATUS_DRAFT,
        ]);

        $this->get('/berita')->assertOk()->assertDontSee('Artikel Rahasia Draf');
        $this->get(route('cms.public.posts.show', $draft->slug))->assertNotFound();

        $archived = CmsPost::create([
            'type' => CmsPost::TYPE_NEWS,
            'slug' => 'artikel-lama-terarsip',
            'title' => 'Artikel Terarsip',
            'summary' => 'Sudah diarsipkan.',
            'content' => '<p>Arsip</p>',
            'status' => CmsPost::STATUS_ARCHIVED,
        ]);

        $this->get(route('cms.public.posts.show', $archived->slug))->assertNotFound();
    }
}
