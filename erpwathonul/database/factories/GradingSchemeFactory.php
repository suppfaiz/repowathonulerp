<?php

namespace Database\Factories;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\RaporOnline\Models\GradingScheme;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GradingScheme>
 */
class GradingSchemeFactory extends Factory
{
    protected $model = GradingScheme::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'education_unit_id' => EducationUnit::factory(),
            'code' => 'GS-'.strtoupper(Str::random(6)),
            'name' => 'Skema Penilaian '.$this->faker->words(2, true),
            'track' => null,
            'passing_score' => 75.00,
            'is_active' => false,
            'description' => 'Skema komponen dan predikat penilaian rapor.',
        ];
    }
}
