<?php

namespace App\Modules\Inventaris\Services;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Services\AccessControlService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class AssetSetup
{
    private const GRANTS = [
        'assets.view' => ['Lihat dan ekspor aset', ['administrator-pondok', 'bendahara', 'pengasuh']],
        'assets.manage' => ['Tambah, ubah, arsipkan dan pulihkan aset', ['administrator-pondok']],
    ];

    public static function ready(): bool
    {
        return Schema::hasTable('inventory_assets')
            && Permission::whereIn('slug', array_keys(self::GRANTS))->count() === count(self::GRANTS);
    }

    public static function install(): void
    {
        if (! Schema::hasTable('inventory_assets')) {
            Schema::create('inventory_assets', function (Blueprint $table): void {
                $table->ulid('id')->primary();
                $table->string('code', 48)->unique();
                $table->string('name', 150);
                $table->string('category', 80)->index();
                $table->string('location', 150);
                $table->string('custodian', 120)->nullable();
                $table->string('condition', 20);
                $table->unsignedInteger('quantity');
                $table->unsignedBigInteger('unit_cost')->nullable();
                $table->date('acquired_on')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedInteger('revision')->default(1);
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();
                $table->index(['archived_at', 'condition']);
            });
        }
        if (Role::query()->exists()) {
            self::installPermissions();
        }
    }

    public static function installPermissions(): void
    {
        DB::transaction(function (): void {
            foreach (self::GRANTS as $slug => [$label, $roles]) {
                $permission = Permission::firstOrCreate(['slug' => $slug], [
                    'module' => 'inventaris', 'name' => $label, 'description' => $label.' di inventaris pondok.',
                ]);
                // Never undo a permission change made by the administrator.
                if (! $permission->wasRecentlyCreated) {
                    continue;
                }
                foreach (Role::whereIn('slug', $roles)->get() as $role) {
                    $role->permissions()->attach($permission->id, ['created_at' => now()]);
                    app(AccessControlService::class)->bumpPermissionVersionForRole($role);
                }
            }
        });
    }
}
