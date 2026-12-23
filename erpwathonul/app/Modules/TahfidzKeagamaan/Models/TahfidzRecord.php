<?php

namespace App\Modules\TahfidzKeagamaan\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Student Qur'an memorization (Ziyadah & Murojaah) progress record.
 */
class TahfidzRecord extends Model
{
    use HasPublicId;

    protected $table = 'tahfidz_records';

    public const RECORD_TYPES = ['ziyadah', 'murojaah'];

    public const QUALITY_GRADES = ['mumtaz', 'jayyid_jiddan', 'jayyid', 'maqbul', 'perlu_bimbingan'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'student_id',
        'mentor_user_id',
        'record_date',
        'record_type',
        'juz_number',
        'surah_name',
        'ayah_start',
        'ayah_end',
        'quality_grade',
        'notes',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'juz_number' => 'integer',
            'ayah_start' => 'integer',
            'ayah_end' => 'integer',
        ];
    }

    public function qualityLabel(): string
    {
        return match ($this->quality_grade) {
            'mumtaz' => 'Mumtaz',
            'jayyid_jiddan' => 'Jayyid Jiddan',
            'jayyid' => 'Jayyid',
            'maqbul' => 'Maqbul',
            'perlu_bimbingan' => 'Perlu Bimbingan',
            default => ucfirst((string) $this->quality_grade),
        };
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_user_id');
    }
}
