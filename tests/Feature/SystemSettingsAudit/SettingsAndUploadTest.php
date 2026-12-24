<?php

namespace Tests\Feature\SystemSettingsAudit;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use App\Modules\SystemSettingsAudit\Models\Setting;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsAndUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, PondokSettingSeeder::class]);
        Storage::fake('local');
    }

    public function test_default_emblem_is_transparent_and_available_with_a_separate_document_root(): void
    {
        $url = route('branding.emblem');
        $this->get('/')->assertOk()->assertSee('src="'.$url.'"', false);
        $this->get('/login')->assertOk()->assertSee('src="'.$url.'"', false);
        $this->actingAs($this->createUserWithRole('administrator-pondok'))
            ->get('/dashboard')->assertOk()->assertSee('src="'.$url.'"', false);

        $this->app->usePublicPath(Storage::disk('local')->path('empty-public'));
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $image = imagecreatefrompng($response->getFile()->getPathname());
        $this->assertSame(127, imagecolorsforindex($image, imagecolorat($image, 0, 0))['alpha']);
    }

    public function test_authorized_admin_can_update_pondok_settings_and_upload_valid_logo(): void
    {
        $admin = $this->createUserWithRole('administrator-pondok');
        $logo = UploadedFile::fake()->image('pondok-logo.png', 200, 200);
        $expectedUpdatedAt = (string) Setting::query()->max('updated_at');

        $this->actingAs($admin)
            ->put('/system/settings', [
                'pondok_name' => 'Pondok Pesantren Darul Ulum',
                'pondok_short_name' => 'PP Darul Ulum',
                'pondok_address' => 'Jl. Raya Pesantren No. 88',
                'pondok_phone' => '021-5551234',
                'pondok_email' => 'sekretariat@darululum.test',
                'pondok_motto' => 'Berilmu dan Berakhlak',
                'pondok_pengasuh_name' => 'KH. Abdullah',
                'pondok_pengasuh_greeting' => 'Ahlan wa sahlan di portal pondok.',
                'pondok_timezone' => 'Asia/Jakarta',
                'pondok_locale' => 'id',
                'security_session_timeout_minutes' => 90,
                'security_admin_mfa_policy' => 'required_for_admins',
                'backup_enabled' => '1',
                'backup_retention_days' => 30,
                'backup_schedule_time' => '02:30',
                'logo' => $logo,
                'expected_updated_at' => $expectedUpdatedAt,
            ])
            ->assertRedirect('/system/settings');

        $logoPath = Setting::query()->where('key', 'branding.logo_path')->value('value');
        $this->assertNotNull($logoPath);
        Storage::disk('local')->assertExists($logoPath);

        $this->get('/branding/logo')->assertOk();
        $this->get('/')->assertOk()->assertSee('src="'.route('branding.asset', 'logo').'"', false);

        $audit = AuditLog::query()->where('event', 'setting.updated')->latest('created_at')->first();
        $this->assertNotNull($audit);
        $this->assertSame('Pondok Pesantren Darul Ulum', $audit->new_values['pondok.name'] ?? null);
    }

    public function test_disguised_php_file_with_png_extension_is_rejected_by_content_validation(): void
    {
        $admin = $this->createUserWithRole('administrator-pondok');
        $fakePng = UploadedFile::fake()->createWithContent('evil.png', "<?php system(\$_GET['cmd']); ?>");

        $this->actingAs($admin)
            ->put('/system/settings', [
                'pondok_name' => 'Pondok Pesantren',
                'pondok_short_name' => 'PP Test',
                'pondok_address' => 'Jl. Test',
                'pondok_phone' => '08123',
                'pondok_email' => 'info@test.local',
                'pondok_motto' => 'Motto',
                'pondok_pengasuh_name' => 'Pengasuh',
                'pondok_pengasuh_greeting' => 'Salam',
                'pondok_timezone' => 'Asia/Jakarta',
                'pondok_locale' => 'id',
                'security_session_timeout_minutes' => 120,
                'security_admin_mfa_policy' => 'optional',
                'backup_retention_days' => 14,
                'backup_schedule_time' => '02:00',
                'logo' => $fakePng,
            ])
            ->assertSessionHasErrors('logo');

        $this->assertNull(Setting::query()->where('key', 'branding.logo_path')->value('value'));
    }

    public function test_pengasuh_can_view_settings_but_cannot_modify_them(): void
    {
        $pengasuh = $this->createUserWithRole('pengasuh');
        $guru = $this->createUserWithRole('guru-ustaz');

        $this->actingAs($pengasuh)->get('/system/settings')->assertOk();
        $this->actingAs($pengasuh)->put('/system/settings', ['pondok_name' => 'Hack'])->assertForbidden();

        $this->actingAs($guru)->get('/system/settings')->assertForbidden();
    }

    public function test_missing_settings_are_created_and_branding_can_be_replaced_and_removed(): void
    {
        $admin = $this->createUserWithRole('administrator-pondok');
        $data = Setting::all()->mapWithKeys(fn ($item) => [str_replace('.', '_', $item->key) => $item->value])->all();
        Setting::whereIn('key', ['backup.enabled', 'pondok.motto', 'branding.favicon_path'])->delete();
        $data['backup_enabled'] = '0';
        $data['pondok_motto'] = 'Motto baru';
        $data['favicon'] = UploadedFile::fake()->image('icon.png', 32, 32);
        $this->actingAs($admin)->put('/system/settings', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('settings', ['key' => 'backup.enabled', 'value' => '0', 'value_type' => 'boolean']);
        $this->assertDatabaseHas('settings', ['key' => 'pondok.motto', 'value' => 'Motto baru']);
        $path = Setting::where('key', 'branding.favicon_path')->value('value');
        Storage::disk('local')->assertExists($path);
        $data['favicon'] = UploadedFile::fake()->image('next.png', 32, 32);
        $this->put('/system/settings', $data)->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($path);
        $path = Setting::where('key', 'branding.favicon_path')->value('value');
        $data['remove_favicon'] = '1';
        unset($data['favicon']);
        $this->put('/system/settings', $data)->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($path);
        $this->get('/branding/favicon')->assertNotFound();
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user;
    }
}
