<?php

namespace App\Modules\MasterDataPegawai\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Non-teaching administrative/support extension data linked 1:1 to a StaffMember record.
 */
class Employee extends Model
{
    protected $table = 'employees';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'staff_member_id',
        'department',
        'position_title',
        'work_shift',
    ];

    public function staffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id');
    }
}
