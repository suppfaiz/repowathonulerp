<?php

namespace Database\Factories;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'education_unit_id' => fn () => EducationUnit::query()->value('id') ?? EducationUnit::factory()->create()->id,
            'nis' => $this->faker->unique()->numerify('2026######'),
            'nisn' => null,
            'nik' => null,
            'full_name' => $this->faker->name(),
            'nickname' => $this->faker->firstName(),
            'gender' => $this->faker->randomElement(['L', 'P']),
            'birth_place' => $this->faker->city(),
            'birth_date' => $this->faker->dateTimeBetween('-18 years', '-7 years')->format('Y-m-d'),
            'entry_year' => 2026,
            'status' => 'aktif',
            'address_line' => $this->faker->streetAddress(),
            'city' => $this->faker->city(),
            'province' => 'Jawa Barat',
        ];
    }
}
