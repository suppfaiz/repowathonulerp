<?php

namespace App\Modules\Inventaris\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use HasUlids;

    protected $table = 'inventory_assets';

    public const CONDITIONS = [
        'baik' => 'Baik',
        'rusak_ringan' => 'Rusak ringan',
        'rusak_berat' => 'Rusak berat',
        'perbaikan' => 'Dalam perbaikan',
    ];

    protected $fillable = [
        'name', 'code', 'category', 'location', 'condition', 'quantity', 'unit_cost', 'acquired_on', 'custodian', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'acquired_on' => 'date', 'archived_at' => 'datetime',
            'unit_cost' => 'integer', 'quantity' => 'integer', 'revision' => 'integer',
        ];
    }

    public function totalCost(): ?int
    {
        return $this->unit_cost === null ? null : $this->unit_cost * $this->quantity;
    }
}
