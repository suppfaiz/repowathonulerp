<?php

namespace Database\Seeders;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Database\Seeder;

/**
 * Seeds baseline pesantren education units (Formal, Diniyah, Tahfidz).
 */
class EducationUnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            [
                'code' => 'MI',
                'name' => 'Madrasah Ibtidaiyah (MI / SDIT)',
                'category' => 'formal',
                'level_order' => 10,
                'description' => 'Jenjang pendidikan dasar formal terintegrasi pesantren.',
                'is_active' => true,
            ],
            [
                'code' => 'MTs',
                'name' => 'Madrasah Tsanawiyah (MTs / SMP)',
                'category' => 'formal',
                'level_order' => 20,
                'description' => 'Jenjang pendidikan menengah pertama formal.',
                'is_active' => true,
            ],
            [
                'code' => 'MA',
                'name' => 'Madrasah Aliyah (MA / SMA)',
                'category' => 'formal',
                'level_order' => 30,
                'description' => 'Jenjang pendidikan menengah atas formal.',
                'is_active' => true,
            ],
            [
                'code' => 'MADIN',
                'name' => 'Madrasah Diniyah Takmiliyah',
                'category' => 'diniyah',
                'level_order' => 40,
                'description' => 'Program pengajian kitab kuning dan ilmu syari kepesantrenan.',
                'is_active' => true,
            ],
            [
                'code' => 'TAHFIDZ',
                'name' => 'Program Tahfidz Al-Qur\'an',
                'category' => 'tahfidz',
                'level_order' => 50,
                'description' => 'Program khusus hafalan Al-Qur\'an bersanad dan murojaah.',
                'is_active' => true,
            ],
        ];

        foreach ($units as $unit) {
            EducationUnit::query()->updateOrCreate(
                ['code' => $unit['code']],
                $unit
            );
        }
    }
}
