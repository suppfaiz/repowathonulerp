<?php

namespace App\Modules\MasterDataSantri\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class StudentGuardian extends Pivot
{
    protected $table = 'student_guardians';

    public const RELATIONSHIPS = ['ayah', 'ibu', 'wali'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary_contact' => 'boolean',
            'is_financial_responsible' => 'boolean',
            'lives_with_guardian' => 'boolean',
        ];
    }
}
