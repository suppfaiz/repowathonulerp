<?php

namespace Tests\Feature\CoreSystem;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\WebsiteCms\Models\CmsPost;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\OperationalErpPermissionSeeder;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\ReportCardPermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardShellTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, PondokSettingSeeder::class]);
    }

    public function test_sidebar_and_dashboard_adapt_to_authenticated_role_permissions(): void
    {
        $superAdmin = $this->createUserWithRole('super-administrator');
        $guru = $this->createUserWithRole('guru-ustaz');
        $wali = $this->createUserWithRole('wali-santri');

        $this->actingAs($superAdmin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Manajemen Pengguna')
            ->assertSee('Peran & Hak Akses')
            ->assertSee('Pengguna Aktif');

        $this->actingAs($guru)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Guru / Ustaz')
            ->assertDontSee('Manajemen Pengguna')
            ->assertDontSee('Peran & Hak Akses');

        $this->actingAs($wali)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Wali Santri')
            ->assertDontSee('Manajemen Pengguna');

        foreach ([
            'administrator-pondok',
            'pengasuh',
            'kepala-sekolah',
            'admin-akademik',
            'wali-kelas',
            'bendahara',
            'pengurus-asrama',
            'santri',
        ] as $roleSlug) {
            $roleUser = $this->createUserWithRole($roleSlug);
            $this->actingAs($roleUser)
                ->get('/dashboard')
                ->assertOk();
        }
    }

    public function test_desktop_metrics_only_link_to_authorized_screens_and_audits(): void
    {
        // This role can read user totals but has no student management or audit access.
        $this->actingAs($this->createUserWithRole('kepala-sekolah'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Tampilkan detail')
            ->assertSee('Santri Aktif')
            ->assertSee(route('system.users.index'))
            ->assertDontSee(route('master-data.students.index'))
            ->assertDontSee(route('system.audit-logs.index'))
            ->assertSee('Pengumuman');

        $response = $this->actingAs($this->createUserWithRole('super-administrator'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Aktivitas audit terbaru')
            ->assertSee(route('system.audit-logs.index'));

        $this->assertSame(
            count($response->viewData('summary')['cards']),
            substr_count($response->getContent(), 'class="desk-metric')
        );
    }

    public function test_mobile_shortcuts_and_activity_follow_account_permissions(): void
    {
        $this->seed([
            MasterDataPermissionSeeder::class,
            AcademicPermissionSeeder::class,
            ReportCardPermissionSeeder::class,
            OperationalErpPermissionSeeder::class,
        ]);

        $guardian = $this->createUserWithRole('wali-santri');
        $this->actingAs($guardian)->get('/dashboard')
            ->assertOk()
            ->assertSee('aria-label="Navigasi bawah"', false)
            ->assertSee('data-preference="pondok.shortcuts.'.$guardian->public_id.'"', false)
            ->assertSee('data-route="academic.my"', false)
            ->assertSee('data-route="report-cards.my"', false)
            ->assertSee('data-route="portal.operational.index"', false)
            ->assertDontSee('data-route="finance.index"', false)
            ->assertDontSee('data-route="system.users.index"', false)
            ->assertDontSee('Aktivitas terbaru');

        $this->actingAs($this->createUserWithRole('bendahara'))->get('/dashboard')
            ->assertOk()
            ->assertSee('data-route="finance.index"', false)
            ->assertDontSee('data-route="portal.operational.index"', false)
            ->assertDontSee('data-route="report-cards.grading.index"', false);

        $this->actingAs($this->createUserWithRole('super-administrator'))->get('/dashboard')
            ->assertOk()
            ->assertSee('Aktivitas terbaru')
            ->assertSee('data-route="system.users.index"', false)
            ->assertDontSee('data-route="academic.my"', false);
    }

    public function test_mobile_feed_only_shows_published_announcements_and_handles_no_shortcuts(): void
    {
        foreach ([
            ['Pengumuman terbuka', CmsPost::STATUS_PUBLISHED, now()->subDay()],
            ['Draf pengumuman', CmsPost::STATUS_DRAFT, now()],
            ['Pengumuman besok', CmsPost::STATUS_PUBLISHED, now()->addDay()],
        ] as [$title, $status, $date]) {
            CmsPost::create([
                'title' => $title,
                'slug' => str($title)->slug()->toString(),
                'type' => CmsPost::TYPE_ANNOUNCEMENT,
                'content' => '<p>Informasi sekolah</p>',
                'status' => $status,
                'published_at' => $date,
            ]);
        }

        $this->actingAs($this->createUserWithRole('santri'))->get('/dashboard')
            ->assertOk()
            ->assertSee('Pengumuman terbuka')
            ->assertDontSee('Draf pengumuman')
            ->assertDontSee('Pengumuman besok')
            ->assertDontSee('data-open="app-edit"', false)
            ->assertSee('id="app-account"', false);
    }

    public function test_portal_navigation_reuses_access_checks_with_database_cache(): void
    {
        $this->seed([MasterDataPermissionSeeder::class, OperationalErpPermissionSeeder::class]);
        $guardian = $this->createUserWithRole('wali-santri');
        config(['cache.default' => 'database']);

        DB::enableQueryLog();
        $this->actingAs($guardian)->get('/dashboard')->assertOk()
            ->assertSee('wire:navigate href="'.route('portal.billing.index').'"', false)
            ->assertDontSee('Manajemen Pengguna');
        $table = DB::connection()->getQueryGrammar()->wrapTable(config('cache.stores.database.table'));
        $reads = collect(DB::getQueryLog())->filter(fn ($entry) => str_contains($entry['query'], "from {$table}"));
        DB::disableQueryLog();

        // A cold cache may take a miss and a hit per key, regardless of menu count.
        $this->assertGreaterThan(0, $reads->count());
        $this->assertLessThanOrEqual(4, $reads->count());

        $this->withHeader('X-Livewire-Navigate', '')->get('/portal/billing')->assertOk()
            ->assertSee('wire:navigate href="'.route('dashboard').'"', false);
        $this->get('/system/users')->assertForbidden();
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user;
    }
}
