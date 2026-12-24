<?php

namespace App\Modules\WebsiteCms\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Models\Setting;
use App\Modules\WebsiteCms\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Structured pondok CMS profile and informational section.
 */
class CmsPage extends Model
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'cms_pages';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const SECTION_KEYS = [
        'profil' => 'Profil Pondok Pesantren',
        'sejarah' => 'Sejarah Berdiri',
        'visi-misi' => 'Visi & Misi',
        'sambutan-pengasuh' => 'Sambutan Pengasuh',
        'struktur-organisasi' => 'Struktur Organisasi',
        'program-pendidikan' => 'Program Pendidikan',
        'fasilitas' => 'Fasilitas Pesantren',
        'kontak-lokasi' => 'Kontak & Lokasi',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'section_key',
        'slug',
        'title',
        'subtitle',
        'summary',
        'content',
        'featured_image_path',
        'structured_items',
        'meta_title',
        'meta_description',
        'status',
        'sort_order',
        'published_at',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'structured_items' => 'array',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public static function defaultProfile(string $name = Setting::DEFAULT_NAME): string
    {
        return '<p>'.e($name).' berdiri sebagai pusat tafaqquh fid-din dan pembinaan karakter santri yang mengintegrasikan penguasaan kitab kuning, sains modern, bahasa Arab/Inggris, serta kemandirian hidup.</p>';
    }

    public function getContentAttribute(?string $value): ?string
    {
        // Only replace the exact starter paragraph, never edited CMS copy.
        if ($this->section_key === 'profil' && $value === self::defaultProfile('Pondok Pesantren Wathonul')) {
            return self::defaultProfile();
        }

        return $value;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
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
