<?php

namespace Database\Factories;

use App\Modules\MasterDataPegawai\Models\StaffMember;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StaffMember>
 */
class StaffMemberFactory extends Factory
{
    protected $model = StaffMember::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'employee_number' => 'NIP-'.$this->faker->unique()->numerify('2026####'),
            'full_name' => $this->faker->name(),
            'gender' => $this->faker->randomElement(['L', 'P']),
            'birth_place' => $this->faker->city(),
            'birth_date' => $this->faker->date('Y-m-d', '-22 years'),
            'phone' => '08'.$this->faker->numerify('##########'),
            'email' => $this->faker->unique()->safeEmail(),
            'address' => $this->faker->address(),
            'last_education' => $this->faker->randomElement(['S1', 'S2', 'MA', 'Pesantren Salaf']),
            'major_field' => $this->faker->randomElement(['Pendidikan Agama Islam', 'Bahasa Arab', 'Tahfidz', 'Administrasi']),
            'personnel_category' => 'guru_ustaz',
            'employment_status' => 'tetap',
            'join_date' => $this->faker->date('Y-m-d', '-1 year'),
        ];
    }
}
