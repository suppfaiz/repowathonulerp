<?php

namespace Database\Factories;

use App\Modules\ManajemenAkademik\Models\Curriculum;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'education_unit_id' => function (array $attributes): int {
                if (! empty($attributes['curriculum_id'])) {
                    return Curriculum::query()->findOrFail($attributes['curriculum_id'])->education_unit_id;
                }

                return EducationUnit::query()->value('id') ?? EducationUnit::factory()->create()->id;
            },
            'curriculum_id' => function (array $attributes): int {
                $unitId = $attributes['education_unit_id'];

                return Curriculum::query()->where('education_unit_id', $unitId)->value('id')
                    ?? Curriculum::query()->create([
                        'education_unit_id' => $unitId,
                        'code' => 'KUR-'.strtoupper(Str::random(6)),
                        'name' => 'Kurikulum Standar',
                        'track' => 'formal',
                        'effective_year' => 2026,
                        'is_active' => true,
                    ])->id;
            },
            'code' => 'SUBJ-'.strtoupper($this->faker->unique()->bothify('??##')),
            'name' => $this->faker->words(2, true),
            'category' => 'umum',
            'grade_level' => '7',
            'weekly_hours' => 2,
            'is_active' => true,
        ];
    }
}
