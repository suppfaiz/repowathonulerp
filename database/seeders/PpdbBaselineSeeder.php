<?php

namespace Database\Seeders;

use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\PpdbOnline\Models\PpdbWave;
use Illuminate\Database\Seeder;

/**
 * Seeds an idempotent starter active PPDB admission wave for the current active academic year.
 */
class PpdbBaselineSeeder extends Seeder
{
    public function run(): void
    {
        $academicYear = AcademicYear::query()->active()->first()
            ?? AcademicYear::query()->latest('id')->first();

        if (! $academicYear) {
            return;
        }

        PpdbWave::query()->updateOrCreate(
            ['code' => 'PPDB-'.$academicYear->code.'-G1'],
            [
                'academic_year_id' => $academicYear->id,
                'name' => "Gelombang 1 PPDB {$academicYear->name}",
                'start_date' => now()->subDays(7)->toDateString(),
                'end_date' => now()->addDays(90)->toDateString(),
                'quota' => 250,
                'registration_fee' => 150000,
                'requirements_summary' => 'Menyiapkan scan/foto Kartu Keluarga (KK), Akta Kelahiran, Pas Foto terbaru, dan Ijazah/SKL apabila sudah diterbitkan.',
                'description' => 'Pendaftaran santri baru jalur reguler formal, diniyah, dan program tahfidz.',
                'is_active' => true,
            ]
        );
    }
}
