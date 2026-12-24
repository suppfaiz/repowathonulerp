<?php

namespace Tests\Feature\Inventaris;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\Inventaris\Models\Asset;
use App\Modules\Inventaris\Services\AssetSetup;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AssetRegisterTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/master-data/aset';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, PondokSettingSeeder::class]);
    }

    private function login(string $role): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', $role)->firstOrFail());
        $this->actingAs($user);
    }

    private function data(): array
    {
        return ['code' => 'elk-001', 'name' => 'Proyektor utama', 'category' => 'Elektronik',
            'quantity' => 2, 'condition' => 'baik', 'location' => 'Ruang kelas', 'custodian' => 'Bagian sarana',
            'unit_cost' => 3200000, 'acquired_on' => '2025-01-07', 'notes' => 'Dari donatur'];
    }

    public function test_register_update_archive_restore_and_prevent_stale_updates(): void
    {
        $this->login('administrator-pondok');
        $this->get(self::URL)->assertOk()->assertSee('Belum ada aset tercatat');
        $this->get(self::URL.'/tambah')->assertOk()->assertSee('Simpan Aset');
        $this->post(self::URL, $this->data())->assertSessionHasNoErrors();
        $asset = Asset::sole();
        $this->assertSame('ELK-001', $asset->code);
        $url = self::URL.'/'.$asset->id;
        $this->get($url)->assertOk()->assertSee('Rp 6.400.000')->assertSee('Dari donatur');
        $this->get($url.'/ubah')->assertOk()->assertSee('Proyektor utama');
        $this->put($url, ['condition' => 'perbaikan', 'location' => 'Kantor', 'revision' => 1] + $this->data())->assertRedirect($url);
        $this->put($url, ['revision' => 1] + $this->data())->assertSessionHas('error');
        $this->get($url)->assertOk()->assertSee('Ruang kelas → Kantor')->assertSee('Baik → Dalam perbaikan');
        $this->patch($url.'/arsip', ['revision' => 2])->assertRedirect($url);
        $this->get(self::URL)->assertOk()->assertDontSee('Proyektor utama');
        $this->get(self::URL.'?archived=1')->assertOk()->assertSee('Proyektor utama');
        $this->put($url, ['revision' => 3] + $this->data())->assertSessionHas('error');
        $this->post(self::URL, $this->data())->assertSessionHasErrors('code');
        $this->patch($url.'/pulihkan', ['revision' => 3])->assertRedirect($url);
        $this->get(self::URL)->assertOk()->assertSee('Proyektor utama');
        $this->assertSame(4, AuditLog::where('auditable_id', $asset->id)->count());
        $this->assertSame('Kantor', $asset->fresh()->location);
    }

    public function test_permissions_are_enforced_on_direct_urls_and_navigation(): void
    {
        $this->get(self::URL)->assertRedirect();
        $this->login('super-administrator');
        $this->post(self::URL, $this->data())->assertSessionHasNoErrors();
        $url = self::URL.'/'.Asset::sole()->id;
        foreach (['bendahara', 'pengasuh'] as $role) {
            $this->login($role);
            $this->get('/dashboard')->assertOk()->assertSee('Aset Pondok');
            $this->get($url)->assertOk()->assertDontSee('Ubah Aset');
            $this->get(self::URL.'/ekspor')->assertOk();
            $this->get(self::URL.'/tambah')->assertForbidden();
            $this->post(self::URL, $this->data())->assertForbidden();
            $this->put($url, $this->data())->assertForbidden();
            $this->patch($url.'/arsip')->assertForbidden();
            $this->patch($url.'/pulihkan')->assertForbidden();
        }
        foreach (['santri', 'wali-santri', 'guru-ustaz'] as $role) {
            $this->login($role);
            $this->get('/dashboard')->assertOk()->assertDontSee('Aset Pondok');
            $this->get(self::URL)->assertForbidden();
            $this->get($url)->assertForbidden();
            $this->get(self::URL.'/ekspor')->assertForbidden();
            $this->post(self::URL.'/aktifkan')->assertForbidden();
        }
    }

    public function test_required_fields_auto_code_filtered_totals_and_csv(): void
    {
        $this->login('super-administrator');
        $this->post(self::URL, ['quantity' => 0, 'unit_cost' => -100, 'condition' => 'unknown',
            'acquired_on' => today()->addDay()->toDateString()] + $this->data())
            ->assertSessionHasErrors(['quantity', 'unit_cost', 'condition', 'acquired_on']);
        $this->post(self::URL, ['notes' => '=SUM(2)'] + $this->data())->assertSessionHasNoErrors();
        $this->post(self::URL, ['code' => null, 'name' => 'Kursi', 'category' => 'Furnitur', 'unit_cost' => null,
            'condition' => 'rusak_berat', 'quantity' => 4] + $this->data())->assertSessionHasNoErrors();
        $this->assertStringStartsWith('AST-', Asset::where('name', 'Kursi')->sole()->code);
        $this->get(self::URL)->assertOk()->assertSee('4 unit belum memiliki harga')->assertSee('Rp 6.400.000')
            ->assertViewHas('totals', fn ($totals) => (int) $totals->damaged === 4 && (int) $totals->units === 6);
        $filter = '?category=Elektronik&q=sarana&condition=baik';
        $this->get(self::URL.$filter)->assertOk()->assertSee('Proyektor utama')->assertDontSee('Kursi')
            ->assertViewHas('totals', fn ($totals) => (int) $totals->units === 2);
        $csv = $this->get(self::URL.'/ekspor'.$filter)->assertOk()->streamedContent();
        $this->assertStringContainsString("'=SUM(2)", $csv);
        $this->assertStringContainsString('6400000', $csv);
        $this->assertStringNotContainsString('Kursi', $csv);
    }

    public function test_existing_cpanel_install_can_activate_once_without_regranting_permissions(): void
    {
        Schema::drop('inventory_assets');
        Permission::where('module', 'inventaris')->delete();
        $this->login('administrator-pondok');
        $this->post(self::URL.'/aktifkan')->assertForbidden();
        $this->login('super-administrator');
        $this->get(self::URL)->assertOk()->assertSee('Aktifkan Inventaris');
        $this->assertFalse(Schema::hasTable('inventory_assets'));
        $this->post(self::URL.'/aktifkan')->assertRedirect(self::URL);
        $this->assertTrue(AssetSetup::ready());
        $this->post(self::URL, $this->data())->assertSessionHasNoErrors();
        $role = Role::where('slug', 'bendahara')->sole();
        $role->permissions()->detach(Permission::where('slug', 'assets.view')->sole()->id);
        $this->post(self::URL.'/aktifkan')->assertRedirect(self::URL);
        AssetSetup::install();
        $this->assertSame(1, Asset::count());
        $this->login('bendahara');
        $this->get(self::URL)->assertForbidden();
    }
}
