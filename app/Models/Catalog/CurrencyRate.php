<?php

namespace App\Models\Catalog;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CurrencyRate extends Model
{
    use HasUuids;

    protected $table = 'catalog.currency_rates';

    protected $fillable = [
        'currency_code',
        'rate',
        'value_date',
        'source',
        'raw_data',
        'scraped_at',
        'created_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:4',
            'value_date' => 'date',
            'scraped_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function isBcv(): bool
    {
        return $this->source === 'bcv';
    }

    public function isManual(): bool
    {
        return $this->source === 'manual';
    }
}