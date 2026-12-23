<?php

namespace Tests\Feature\CoreSystem;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Livewire\ScheduleBoard;
use App\Modules\MasterDataSantri\Livewire\StudentDirectory;
use App\Modules\RaporOnline\Livewire\ReportCardDirectory;
use App\Support\Navigation\SidebarRegistry;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\OperationalErpPermissionSeeder;
use Database\Seeders\ReportCardPermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WebsiteAndPpdbPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FamilyPortalAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class, MasterDataPermissionSeeder::class, AcademicPermissionSeeder::class,
            ReportCardPermissionSeeder::class, OperationalErpPermissionSeeder::class, WebsiteAndPpdbPermissionSeeder::class,
        ]);
    }

    private function account(string ...$roles): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::whereIn('slug', $roles)->pluck('id'));

        return $user;
    }

    public function test_family_roles_see_only_their_portal_and_cannot_open_staff_pages(): void
    {
        $registry = app(SidebarRegistry::class);
        $staffRoutes = collect($registry->forUser($this->account('super-administrator')))
            ->pluck('items')->collapse()->pluck('route')->reject(fn ($route) => $route === 'dashboard');

        foreach (['wali-santri', 'santri'] as $role) {
            $portal = ['dashboard', 'portal.students.index', 'academic.my', 'report-cards.my'];
            if ($role === 'wali-santri') {
                $portal[] = 'portal.billing.index';
            }
            $portal[] = 'portal.operational.index';
            $user = $this->account($role);
            $this->actingAs($user);
            $this->assertSame($portal, collect($registry->forUser($user))->pluck('items')->collapse()->pluck('route')->all());
            foreach ($portal as $route) {
                $this->get(route($route))->assertOk();
            }
            $this->get('/dashboard')->assertDontSee('Master Data')->assertDontSee('Jadwal Pelajaran')
                ->assertDontSee('Verifikasi & Rapor')->assertDontSee('Sistem & Keamanan');
            if ($role === 'wali-santri') {
                $this->get('/dashboard')->assertSee('data-route="portal.billing.index"', false);
                $this->get('/portal/billing')->assertSee('Belum ada santri tertaut');
            } else {
                $this->get('/portal/billing')->assertForbidden();
            }
            foreach ($staffRoutes as $route) {
                $this->assertSame(403, $this->get(route($route))->status(), $role.' '.$route);
            }
            foreach ([StudentDirectory::class, ScheduleBoard::class, ReportCardDirectory::class] as $component) {
                Livewire::actingAs($user)->test($component)->assertForbidden();
            }
        }
    }

    public function test_staff_permissions_cannot_be_granted_through_a_family_role(): void
    {
        $admin = $this->account('super-administrator');
        $role = Role::where('slug', 'wali-santri')->firstOrFail();
        $permission = Permission::where('slug', 'students.view')->firstOrFail();
        $this->actingAs($admin)->get('/system/roles/wali-santri/edit')
            ->assertOk()->assertSee('portal.students.view')->assertDontSee('Lihat Data Santri');
        $this->put('/system/roles/wali-santri', ['permissions' => [$permission->id]])->assertSessionHasErrors('permissions.0');

        // Even a stale database assignment must not promote a portal account.
        $role->permissions()->attach($permission->id);
        $guardian = $this->account('wali-santri');
        $this->assertFalse($guardian->can('students.view'));
        $this->actingAs($guardian)->get('/master-data/students')->assertForbidden();

        $teacher = $this->account('wali-santri', 'guru-ustaz');
        $this->assertTrue($teacher->can('students.view'));
        $this->actingAs($teacher)->get('/master-data/students')->assertOk();
        $this->get('/portal/santri')->assertOk();
    }
}
