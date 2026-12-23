<?php

namespace App\Modules\WebsiteCms\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\WebsiteCms\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Public pondok news article or official announcement managed in the CMS.
 */
class CmsPost extends Model
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'cms_posts';

    public const TYPE_NEWS = 'berita';

    public const TYPE_ANNOUNCEMENT = 'pengumuman';

    public const TYPES = [
        self::TYPE_NEWS => 'Berita / Artikel',
        self::TYPE_ANNOUNCEMENT => 'Pengumuman Resmi',
    ];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_PUBLISHED => 'Terbit',
        self::STATUS_ARCHIVED => 'Arsip',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'type',
        'slug',
        'title',
        'category',
        'summary',
        'content',
        'cover_image_path',
        'meta_title',
        'meta_description',
        'is_featured',
        'status',
        'published_at',
        'author_id',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && ($this->published_at === null || $this->published_at->lessThanOrEqualTo(now()));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
