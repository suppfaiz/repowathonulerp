<?php

namespace App\Modules\PpdbOnline\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\PpdbOnline\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Private requirement document uploaded during online PPDB registration or revision.
 */
class PpdbApplicantDocument extends Model
{
    use HasPublicId;

    protected $table = 'ppdb_applicant_documents';

    public const CATEGORIES = [
        'kk' => 'Kartu Keluarga (KK)',
        'akta_kelahiran' => 'Akta Kelahiran',
        'ijazah' => 'Ijazah / Surat Keterangan Lulus',
        'ktp_wali' => 'KTP Orang Tua / Wali',
        'pas_foto' => 'Pas Foto Calon Santri',
        'lainnya' => 'Dokumen Pendukung Lainnya',
    ];

    public const VERIFICATION_STATUSES = [
        'pending' => 'Menunggu Pemeriksaan',
        'approved' => 'Sesuai / Sah',
        'rejected' => 'Ditolak / Perlu Diulang',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'ppdb_applicant_id',
        'category',
        'title',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size_bytes',
        'verification_status',
        'verification_notes',
        'verified_by',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(PpdbApplicant::class, 'ppdb_applicant_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
