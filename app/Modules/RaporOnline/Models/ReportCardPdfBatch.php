<?php

namespace App\Modules\RaporOnline\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\RaporOnline\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tracks shared-hosting-safe chunked ZIP generation of classroom report card PDFs.
 */
class ReportCardPdfBatch extends Model
{
    use HasPublicId;

    protected $table = 'report_card_pdf_batches';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Menunggu',
        self::STATUS_PROCESSING => 'Sedang Diproses',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_FAILED => 'Gagal',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'classroom_id',
        'semester_id',
        'requested_by',
        'status',
        'chunk_size',
        'total_count',
        'processed_count',
        'last_processed_report_card_id',
        'archive_path',
        'error_message',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chunk_size' => 'integer',
            'total_count' => 'integer',
            'processed_count' => 'integer',
            'last_processed_report_card_id' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function progressPercent(): int
    {
        if ($this->total_count <= 0) {
            return $this->status === self::STATUS_COMPLETED ? 100 : 0;
        }

        return (int) min(100, round(($this->processed_count / $this->total_count) * 100));
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
