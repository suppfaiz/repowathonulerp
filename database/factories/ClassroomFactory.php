<?php

namespace Database\Factories;

use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    protected $model = Classroom::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'academic_year_id' => fn () => AcademicYear::query()->value('id') ?? AcademicYear::factory()->create()->id,
            'education_unit_id' => fn () => EducationUnit::query()->value('id') ?? EducationUnit::factory()->create()->id,
            'homeroom_teacher_id' => null,
            'code' => 'KLS-'.strtoupper($this->faker->unique()->bothify('##?')),
            'name' => 'Kelas '.$this->faker->unique()->bothify('7-?'),
            'grade_level' => '7',
            'grade_order' => 7,
            'room_name' => 'Gedung A',
            'gender_policy' => 'campur',
            'capacity' => 30,
            'is_active' => true,
        ];
    }
}
