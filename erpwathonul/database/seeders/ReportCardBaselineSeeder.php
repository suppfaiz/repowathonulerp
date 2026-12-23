<?php

namespace Database\Seeders;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\RaporOnline\Models\AssessmentComponent;
use App\Modules\RaporOnline\Models\GradingPredicate;
use App\Modules\RaporOnline\Models\GradingScheme;
use Illuminate\Database\Seeder;

/**
 * Seeds idempotent default 100%-weighted grading schemes and A/B/C/D predicates per active education unit.
 */
class ReportCardBaselineSeeder extends Seeder
{
    public function run(): void
    {
        $units = EducationUnit::query()->active()->orderBy('level_order')->get();

        $defaultComponents = [
            ['code' => 'TGS', 'name' => 'Tugas & Harian', 'weight_percent' => 25, 'sort_order' => 1],
            ['code' => 'PRK', 'name' => 'Praktik / Hafalan', 'weight_percent' => 20, 'sort_order' => 2],
            ['code' => 'PTS', 'name' => 'Penilaian Tengah Semester', 'weight_percent' => 25, 'sort_order' => 3],
            ['code' => 'PAS', 'name' => 'Penilaian Akhir Semester', 'weight_percent' => 30, 'sort_order' => 4],
        ];

        $defaultPredicates = [
            ['letter' => 'A', 'min_score' => 90.00, 'max_score' => 100.00, 'description' => 'Sangat Baik (Mumtaz)', 'sort_order' => 1],
            ['letter' => 'B', 'min_score' => 80.00, 'max_score' => 89.99, 'description' => 'Baik (Jayyid)', 'sort_order' => 2],
            ['letter' => 'C', 'min_score' => 70.00, 'max_score' => 79.99, 'description' => 'Cukup (Maqbul)', 'sort_order' => 3],
            ['letter' => 'D', 'min_score' => 0.00, 'max_score' => 69.99, 'description' => 'Perlu Bimbingan', 'sort_order' => 4],
        ];

        foreach ($units as $unit) {
            $code = 'STD-'.strtoupper($unit->code);

            $scheme = GradingScheme::query()->updateOrCreate(
                ['code' => $code],
                [
                    'education_unit_id' => $unit->id,
                    'name' => "Skema Penilaian Standar {$unit->code}",
                    'track' => null,
                    'passing_score' => 75.00,
                    'is_active' => true,
                    'description' => "Konfigurasi awal komponen penilaian 100% dan skala predikat untuk unit {$unit->name}.",
                ]
            );

            foreach ($defaultComponents as $component) {
                AssessmentComponent::query()->updateOrCreate(
                    ['grading_scheme_id' => $scheme->id, 'code' => $component['code']],
                    [
                        'name' => $component['name'],
                        'weight_percent' => $component['weight_percent'],
                        'sort_order' => $component['sort_order'],
                    ]
                );
            }

            foreach ($defaultPredicates as $predicate) {
                GradingPredicate::query()->updateOrCreate(
                    ['grading_scheme_id' => $scheme->id, 'letter' => $predicate['letter']],
                    [
                        'min_score' => $predicate['min_score'],
                        'max_score' => $predicate['max_score'],
                        'description' => $predicate['description'],
                        'sort_order' => $predicate['sort_order'],
                    ]
                );
            }
        }
    }
}
