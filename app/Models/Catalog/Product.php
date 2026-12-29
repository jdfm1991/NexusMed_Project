<?php

namespace App\Models\Catalog;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasUuids;
    use BelongsToTenant;
    use SoftDeletes;
    use HasFactory;

    protected $table = 'catalog.products';

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'description',
        'category_id',
        'unit_id',
        'price_usd',
        'tax_classification',
        'stock_tracked',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_usd' => 'decimal:2',
            'stock_tracked' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function isTaxed(): bool
    {
        return $this->tax_classification === 'taxed';
    }
}