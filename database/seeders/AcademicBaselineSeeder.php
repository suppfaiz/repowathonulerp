<?php

namespace Database\Seeders;

use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Curriculum;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Database\Seeder;

/**
 * Seeds idempotent baseline academic calendar, curricula, and starter subjects.
 */
class AcademicBaselineSeeder extends Seeder
{
    public function run(): void
    {
        $hasActiveYear = AcademicYear::query()->where('is_active', true)->exists();

        $academicYear = AcademicYear::query()->firstOrCreate(
            ['code' => '2026-2027'],
            [
                'name' => 'Tahun Ajaran 2026/2027',
                'start_date' => '2026-07-13',
                'end_date' => '2027-06-30',
                'is_active' => ! $hasActiveYear,
                'status' => ! $hasActiveYear ? 'aktif' : 'draft',
                'notes' => 'Tahun ajaran dasar hasil seeder Phase 3.',
            ]
        );

        $hasActiveSemester = Semester::query()->where('is_active', true)->exists();

        Semester::query()->firstOrCreate(
            ['code' => '2026-2027-GANJIL'],
            [
                'academic_year_id' => $academicYear->id,
                'name' => 'Semester Ganjil 2026/2027',
                'term_order' => 1,
                'start_date' => '2026-07-13',
                'end_date' => '2026-12-20',
                'is_active' => ! $hasActiveSemester,
                'status' => ! $hasActiveSemester ? 'aktif' : 'draft',
            ]
        );

        Semester::query()->firstOrCreate(
            ['code' => '2026-2027-GENAP'],
            [
                'academic_year_id' => $academicYear->id,
                'name' => 'Semester Genap 2026/2027',
                'term_order' => 2,
                'start_date' => '2027-01-04',
                'end_date' => '2027-06-30',
                'is_active' => false,
                'status' => 'draft',
            ]
        );

        $units = EducationUnit::query()->get()->keyBy('code');

        if ($mts = $units->get('MTs')) {
            $curriculum = Curriculum::query()->firstOrCreate(
                ['code' => 'KUR-MTS-2026'],
                [
                    'education_unit_id' => $mts->id,
                    'name' => 'Kurikulum Merdeka MTs 2026',
                    'track' => 'formal',
                    'effective_year' => 2026,
                    'is_active' => true,
                    'description' => 'Kurikulum formal tingkat Madrasah Tsanawiyah.',
                ]
            );

            $mtsSubjects = [
                ['code' => 'MTK-MTS', 'name' => 'Matematika', 'category' => 'umum', 'grade_level' => '7', 'weekly_hours' => 4],
                ['code' => 'BIN-MTS', 'name' => 'Bahasa Indonesia', 'category' => 'umum', 'grade_level' => '7', 'weekly_hours' => 4],
                ['code' => 'FQH-MTS', 'name' => 'Fikih', 'category' => 'diniyah', 'grade_level' => '7', 'weekly_hours' => 2],
            ];

            foreach ($mtsSubjects as $subject) {
                Subject::query()->firstOrCreate(
                    ['curriculum_id' => $curriculum->id, 'code' => $subject['code']],
                    array_merge($subject, [
                        'education_unit_id' => $mts->id,
                        'is_active' => true,
                    ])
                );
            }
        }

        if ($madin = $units->get('MADIN')) {
            $curriculum = Curriculum::query()->firstOrCreate(
                ['code' => 'KUR-MADIN-2026'],
                [
                    'education_unit_id' => $madin->id,
                    'name' => 'Kurikulum Madrasah Diniyah Takmiliyah',
                    'track' => 'diniyah',
                    'effective_year' => 2026,
                    'is_active' => true,
                    'description' => 'Kurikulum pengajian kitab kuning dan diniyah malam.',
                ]
            );

            $madinSubjects = [
                ['code' => 'NHW-MDN', 'name' => 'Nahwu (Al-Jurumiyah)', 'category' => 'diniyah', 'grade_level' => 'Ula 1', 'weekly_hours' => 3],
                ['code' => 'TRF-MDN', 'name' => 'Tafsir Jalalain', 'category' => 'diniyah', 'grade_level' => 'Ula 1', 'weekly_hours' => 2],
            ];

            foreach ($madinSubjects as $subject) {
                Subject::query()->firstOrCreate(
                    ['curriculum_id' => $curriculum->id, 'code' => $subject['code']],
                    array_merge($subject, [
                        'education_unit_id' => $madin->id,
                        'is_active' => true,
                    ])
                );
            }
        }

        if ($tahfidz = $units->get('TAHFIDZ')) {
            $curriculum = Curriculum::query()->firstOrCreate(
                ['code' => 'KUR-TAHFIDZ-2026'],
                [
                    'education_unit_id' => $tahfidz->id,
                    'name' => 'Kurikulum Tahfidzul Qur\'an',
                    'track' => 'tahfidz',
                    'effective_year' => 2026,
                    'is_active' => true,
                    'description' => 'Program tahfidz dan murajaah Al-Qur\'an.',
                ]
            );

            Subject::query()->firstOrCreate(
                ['curriculum_id' => $curriculum->id, 'code' => 'THF-QRN'],
                [
                    'education_unit_id' => $tahfidz->id,
                    'name' => 'Halaqah Tahfidz Al-Qur\'an',
                    'category' => 'tahfidz',
                    'grade_level' => 'Tahfidz',
                    'weekly_hours' => 6,
                    'is_active' => true,
                ]
            );
        }
    }
}
