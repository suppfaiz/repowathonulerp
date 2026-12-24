<?php

namespace Tests\Feature\WebsiteCms;

use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Models\Setting;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use App\Modules\WebsiteCms\Models\CmsPage;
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
            ->assertSee('Pondok Pesantren Wathonnul Quran')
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

    public function test_existing_installations_display_the_corrected_name_without_writing_on_page_load(): void
    {
        Setting::where('key', 'pondok.name')->update(['value' => 'Pondok Pesantren Wathonul Islam']);
        Setting::where('key', 'pondok.short_name')->update(['value' => 'PP Wathonul']);
        CmsPage::where('section_key', 'profil')->update(['content' => CmsPage::defaultProfile('Pondok Pesantren Wathonul')]);

        $this->get('/login')->assertOk()->assertSee('Pondok Pesantren Wathonnul Quran')->assertDontSee('Wathonul Islam');
        $this->get('/profil')->assertOk()->assertSee('Pondok Pesantren Wathonnul Quran berdiri')->assertDontSee('Wathonul Islam');
        $this->assertSame('Wathonnul Quran', app(SettingService::class)->get('pondok.short_name'));
        $this->assertDatabaseHas('settings', ['key' => 'pondok.name', 'value' => 'Pondok Pesantren Wathonul Islam']);
    }

    public function test_custom_identity_and_profile_are_preserved(): void
    {
        Setting::where('key', 'pondok.name')->update(['value' => 'Pondok Pesantren Al Hikmah']);
        Setting::where('key', 'pondok.short_name')->update(['value' => 'PP Al Hikmah']);
        CmsPage::where('section_key', 'profil')->update(['content' => '<p>Sejarah Al Hikmah.</p>']);

        $this->get('/profil')->assertOk()->assertSee('Pondok Pesantren Al Hikmah')->assertSee('Sejarah Al Hikmah.')->assertDontSee('Wathonnul Quran');
        $this->assertSame('PP Al Hikmah', app(SettingService::class)->get('pondok.short_name'));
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
