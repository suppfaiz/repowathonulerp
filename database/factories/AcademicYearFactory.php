<?php

namespace Database\Factories;

use App\Modules\ManajemenAkademik\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    public function definition(): array
    {
        $startYear = $this->faker->unique()->numberBetween(2020, 2099);
        $endYear = $startYear + 1;

        return [
            'public_id' => (string) Str::ulid(),
            'code' => sprintf('%d-%d', $startYear, $endYear),
            'name' => sprintf('Tahun Ajaran %d/%d', $startYear, $endYear),
            'start_date' => sprintf('%d-07-01', $startYear),
            'end_date' => sprintf('%d-06-30', $endYear),
            'is_active' => false,
            'status' => 'draft',
            'notes' => null,
        ];
    }
}
