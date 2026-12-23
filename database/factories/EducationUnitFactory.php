<?php

namespace Database\Factories;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EducationUnit>
 */
class EducationUnitFactory extends Factory
{
    protected $model = EducationUnit::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'code' => strtoupper($this->faker->unique()->lexify('UN???')),
            'name' => 'Unit '.$this->faker->words(2, true),
            'category' => $this->faker->randomElement(['formal', 'diniyah', 'tahfidz']),
            'level_order' => $this->faker->numberBetween(10, 90),
            'description' => $this->faker->sentence(),
            'is_active' => true,
        ];
    }
}
