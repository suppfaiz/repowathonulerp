<?php

namespace Tests\Unit;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\RaporOnline\Models\GradingScheme;
use App\Modules\RaporOnline\Services\GradingSchemeService;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GradingWeightAndCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_activating_scheme_with_weights_not_equal_to_100_is_rejected(): void
    {
        $unit = EducationUnit::factory()->create();
        $actor = User::factory()->create();
        $service = app(GradingSchemeService::class);

        $scheme = $service->create([
            'education_unit_id' => $unit->id,
            'code' => 'TEST-90',
            'name' => 'Skema 90 Persen',
            'passing_score' => 75,
            'components' => [
                ['code' => 'TGS', 'name' => 'Tugas', 'weight_percent' => 40, 'sort_order' => 1],
                ['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 50, 'sort_order' => 2],
            ],
            'predicates' => [
                ['letter' => 'A', 'min_score' => 85.00, 'max_score' => 100.00, 'description' => 'Sangat Baik'],
                ['letter' => 'B', 'min_score' => 70.00, 'max_score' => 84.99, 'description' => 'Baik'],
                ['letter' => 'C', 'min_score' => 0.00, 'max_score' => 69.99, 'description' => 'Cukup'],
            ],
        ], $actor);

        $this->expectException(ValidationException::class);

        $service->activate($scheme, $actor);
    }

    public function test_overlapping_or_gapped_predicate_bands_are_rejected(): void
    {
        $unit = EducationUnit::factory()->create();
        $actor = User::factory()->create();
        $service = app(GradingSchemeService::class);

        $this->expectException(ValidationException::class);

        $service->create([
            'education_unit_id' => $unit->id,
            'code' => 'TEST-GAP',
            'name' => 'Skema Gap Predikat',
            'passing_score' => 75,
            'components' => [
                ['code' => 'TGS', 'name' => 'Tugas', 'weight_percent' => 50, 'sort_order' => 1],
                ['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 50, 'sort_order' => 2],
            ],
            'predicates' => [
                ['letter' => 'A', 'min_score' => 90.00, 'max_score' => 100.00, 'description' => 'Sangat Baik'],
                ['letter' => 'B', 'min_score' => 75.00, 'max_score' => 85.00, 'description' => 'Gap 85.01-89.99'],
                ['letter' => 'C', 'min_score' => 0.00, 'max_score' => 74.99, 'description' => 'Cukup'],
            ],
        ], $actor);
    }

    public function test_weighted_average_and_predicate_lookup_match_spec_example(): void
    {
        $unit = EducationUnit::factory()->create();
        $actor = User::factory()->create();
        $service = app(GradingSchemeService::class);

        $scheme = $service->create([
            'education_unit_id' => $unit->id,
            'code' => 'TEST-100',
            'name' => 'Skema Valid 100',
            'passing_score' => 75,
            'components' => [
                ['code' => 'TGS', 'name' => 'Tugas', 'weight_percent' => 30, 'sort_order' => 1],
                ['code' => 'PTS', 'name' => 'PTS', 'weight_percent' => 30, 'sort_order' => 2],
                ['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 40, 'sort_order' => 3],
            ],
            'predicates' => [
                ['letter' => 'A', 'min_score' => 90.00, 'max_score' => 100.00, 'description' => 'Sangat Baik'],
                ['letter' => 'B', 'min_score' => 80.00, 'max_score' => 89.99, 'description' => 'Baik'],
                ['letter' => 'C', 'min_score' => 70.00, 'max_score' => 79.99, 'description' => 'Cukup'],
                ['letter' => 'D', 'min_score' => 0.00, 'max_score' => 69.99, 'description' => 'Perlu Bimbingan'],
            ],
        ], $actor);

        $activated = $service->activate($scheme, $actor);
        $this->assertTrue($activated->is_active);

        $components = $activated->components()->get()->keyBy('code');
        $result = $service->calculateSubjectResult($activated, [
            $components['TGS']->id => 80.00,
            $components['PTS']->id => 90.00,
            $components['PAS']->id => 85.00,
        ]);

        // 80*0.30 + 90*0.30 + 85*0.40 = 24 + 27 + 34 = 85.00 -> Predikat B
        $this->assertSame(85.00, $result['final_score']);
        $this->assertSame('B', $result['predicate_letter']);
        $this->assertSame('Baik', $result['predicate_description']);
        $this->assertInstanceOf(GradingScheme::class, $activated);
        $this->assertNotNull(AuditLogService::class);
    }
}
