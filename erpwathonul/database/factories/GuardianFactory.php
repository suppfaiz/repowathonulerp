<?php

namespace Database\Factories;

use App\Modules\MasterDataSantri\Models\Guardian;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Guardian>
 */
class GuardianFactory extends Factory
{
    protected $model = Guardian::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'full_name' => $this->faker->name(),
            'nik' => null,
            'gender' => $this->faker->randomElement(['L', 'P']),
            'phone' => $this->faker->numerify('08##########'),
            'occupation' => $this->faker->jobTitle(),
            'address_line' => $this->faker->streetAddress(),
            'city' => $this->faker->city(),
            'province' => 'Jawa Barat',
            'is_active' => true,
        ];
    }
}
