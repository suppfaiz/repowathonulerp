<?php

namespace Database\Seeders;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeds an initial Super Administrator account if none exists yet.
 */
class InitialAdminSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRole = Role::query()->where('slug', 'super-administrator')->first();

        if ($superAdminRole === null) {
            return;
        }

        if ($superAdminRole->users()->exists()) {
            return;
        }

        $password = app()->runningUnitTests() ? Str::random(32) : env('SEED_ADMIN_PASSWORD');
        if (! is_string($password) || blank($password)) {
            $this->command?->warn('Akun awal belum dibuat. Isi SEED_ADMIN_PASSWORD di .env lalu jalankan php artisan db:seed --class=InitialAdminSeeder.');

            return;
        }

        $admin = User::query()->create([
            'name' => 'Super Administrator',
            'username' => 'superadmin',
            'email' => env('SEED_ADMIN_EMAIL', 'superadmin@pesantren.test'),
            'password' => Hash::make($password),
            'is_active' => true,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $admin->roles()->attach($superAdminRole->id, ['created_at' => now()]);
    }
}
