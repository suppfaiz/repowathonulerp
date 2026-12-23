<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    private const SCOPED = [
        'students.view' => 'Lihat profil santri tertaut',
        'documents.view' => 'Unduh dokumen yang dibagikan kepada keluarga',
        'enrollments.view' => 'Lihat penempatan santri tertaut',
        'schedules.view' => 'Lihat jadwal kelas santri tertaut',
        'schedules.export' => 'Unduh jadwal kelas santri tertaut',
        'report-cards.view' => 'Lihat rapor terbit santri tertaut',
        'report-cards.export' => 'Unduh rapor terbit santri tertaut',
    ];

    public function up(): void
    {
        $this->movePermissions(false);
    }

    public function down(): void
    {
        $this->movePermissions(true);
    }

    private function movePermissions(bool $rollback): void
    {
        DB::transaction(function () use ($rollback): void {
            $roles = DB::table('roles')->whereIn('slug', ['santri', 'wali-santri'])->pluck('id');
            foreach (self::SCOPED as $slug => $name) {
                $portal = 'portal.'.$slug;
                if (! $rollback) {
                    DB::table('permissions')->insertOrIgnore([
                        'slug' => $portal, 'name' => $name, 'module' => 'portal',
                        'description' => 'Hanya berlaku untuk data sendiri atau anak yang terhubung dengan akun ini.',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                $from = DB::table('permissions')->where('slug', $rollback ? $portal : $slug)->value('id');
                $to = DB::table('permissions')->where('slug', $rollback ? $slug : $portal)->value('id');
                if ($from && $to) {
                    $links = DB::table('permission_role')->whereIn('role_id', $roles)->where('permission_id', $from);
                    foreach ($links->get() as $link) {
                        DB::table('permission_role')->insertOrIgnore([
                            'role_id' => $link->role_id, 'permission_id' => $to, 'created_at' => $link->created_at,
                        ]);
                    }
                    $links->delete();
                }
                if ($rollback) {
                    DB::table('permissions')->where('slug', $portal)->delete();
                }
            }

            DB::table('users')->whereIn('id', DB::table('role_user')->select('user_id')->whereIn('role_id', $roles))
                ->increment('permission_version');
        });
    }
};
