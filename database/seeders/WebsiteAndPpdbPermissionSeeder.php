<?php

namespace Database\Seeders;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Seeds Phase 5 Website CMS & PPDB Online permissions across all 11 institutional roles.
 */
class WebsiteAndPpdbPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'cms.pages.view', 'module' => 'website-cms', 'name' => 'Lihat Halaman & Profil CMS', 'description' => 'Melihat manajemen konten profil, sejarah, visi-misi, program, fasilitas, dan kontak pondok.'],
            ['slug' => 'cms.pages.manage', 'module' => 'website-cms', 'name' => 'Kelola Halaman & Profil CMS', 'description' => 'Menyunting dan menerbitkan konten profil serta informasi utama website pondok.'],
            ['slug' => 'cms.posts.view', 'module' => 'website-cms', 'name' => 'Lihat Berita & Pengumuman CMS', 'description' => 'Melihat daftar artikel berita dan pengumuman website pondok.'],
            ['slug' => 'cms.posts.manage', 'module' => 'website-cms', 'name' => 'Kelola Berita & Pengumuman CMS', 'description' => 'Membuat, menyunting, menerbitkan, dan mengarsipkan berita serta pengumuman website.'],
            ['slug' => 'cms.gallery.view', 'module' => 'website-cms', 'name' => 'Lihat Galeri Foto CMS', 'description' => 'Melihat manajemen album dan foto kegiatan pondok.'],
            ['slug' => 'cms.gallery.manage', 'module' => 'website-cms', 'name' => 'Kelola Galeri Foto CMS', 'description' => 'Mengunggah, memperbarui, mengurutkan, dan menerbitkan foto galeri website.'],
            ['slug' => 'ppdb.waves.view', 'module' => 'ppdb', 'name' => 'Lihat Gelombang PPDB', 'description' => 'Melihat jadwal gelombang dan kuota penerimaan santri baru.'],
            ['slug' => 'ppdb.waves.manage', 'module' => 'ppdb', 'name' => 'Kelola Gelombang PPDB', 'description' => 'Membuat, memperbarui, dan mengaktifkan gelombang pendaftaran PPDB Online.'],
            ['slug' => 'ppdb.applicants.view', 'module' => 'ppdb', 'name' => 'Lihat Pendaftar & Berkas PPDB', 'description' => 'Melihat daftar calon santri dan mengakses berkas persyaratan privat.'],
            ['slug' => 'ppdb.applicants.verify', 'module' => 'ppdb', 'name' => 'Verifikasi Berkas PPDB', 'description' => 'Memverifikasi kelengkapan berkas pendaftar atau meminta perbaikan dokumen.'],
            ['slug' => 'ppdb.applicants.decide', 'module' => 'ppdb', 'name' => 'Tetapkan Keputusan Seleksi PPDB', 'description' => 'Menetapkan status kelulusan pendaftar PPDB (Diterima, Cadangan, Ditolak).'],
            ['slug' => 'ppdb.applicants.convert', 'module' => 'ppdb', 'name' => 'Konversi Pendaftar ke Master Santri', 'description' => 'Mengonversi pendaftar berstatus Diterima menjadi data Santri Phase 2 tanpa duplikasi.'],
        ];

        $permissionMap = [];
        foreach ($permissions as $data) {
            $permission = Permission::query()->updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
            $permissionMap[$permission->slug] = $permission->id;
        }

        $allSlugs = array_keys($permissionMap);

        $rolePermissions = [
            'super-administrator' => $allSlugs,
            'administrator-pondok' => $allSlugs,
            'admin-akademik' => [
                'cms.pages.view',
                'cms.posts.view',
                'cms.gallery.view',
                'ppdb.waves.view',
                'ppdb.waves.manage',
                'ppdb.applicants.view',
                'ppdb.applicants.verify',
                'ppdb.applicants.decide',
                'ppdb.applicants.convert',
            ],
            'pengasuh' => [
                'cms.pages.view',
                'cms.posts.view',
                'cms.gallery.view',
                'ppdb.waves.view',
                'ppdb.applicants.view',
                'ppdb.applicants.decide',
            ],
            'kepala-sekolah' => [
                'cms.pages.view',
                'cms.posts.view',
                'cms.gallery.view',
                'ppdb.waves.view',
                'ppdb.applicants.view',
                'ppdb.applicants.decide',
            ],
        ];

        $now = now();
        foreach ($rolePermissions as $roleSlug => $slugs) {
            $role = Role::query()->where('slug', $roleSlug)->first();
            if (! $role) {
                continue;
            }

            $syncPayload = [];
            foreach ($slugs as $slug) {
                if (isset($permissionMap[$slug])) {
                    $syncPayload[$permissionMap[$slug]] = ['created_at' => $now];
                }
            }
            $role->permissions()->syncWithoutDetaching($syncPayload);
        }
    }
}
