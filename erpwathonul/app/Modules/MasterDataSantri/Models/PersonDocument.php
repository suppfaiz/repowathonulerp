<?php

namespace App\Modules\MasterDataSantri\Models;

use App\Modules\CoreSystem\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/**
 * Private administrative document metadata owned by a student or staff member.
 */
class PersonDocument extends Model
{
    protected $table = 'person_documents';

    public const CATEGORIES = [
        'kk' => 'Kartu Keluarga (KK)',
        'akta_kelahiran' => 'Akta Kelahiran',
        'ijazah' => 'Ijazah / SKHUN',
        'ktp_wali' => 'KTP Orang Tua / Wali',
        'surat_kesehatan' => 'Surat Keterangan Kesehatan',
        'sk_pegawai' => 'SK Pengangkatan / Tugas',
        'sertifikat' => 'Sertifikat / Piagam',
        'lainnya' => 'Dokumen Lainnya',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'documentable_type',
        'documentable_id',
        'category',
        'title',
        'document_number',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size_bytes',
        'is_guardian_visible',
        'issued_at',
        'expires_at',
        'uploaded_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (PersonDocument $doc): void {
            if (empty($doc->public_id)) {
                $doc->public_id = (string) Str::ulid();
            }
        });

        static::updating(function (PersonDocument $doc): void {
            if ($doc->isDirty('public_id')) {
                $doc->public_id = (string) $doc->getOriginal('public_id');
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'is_guardian_visible' => 'boolean',
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
