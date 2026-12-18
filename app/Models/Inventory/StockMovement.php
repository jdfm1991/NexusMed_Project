<?php

namespace App\Models\Inventory;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'inventory.stock_movements';

    protected $fillable = [
        'tenant_id',
        'stock_item_id',
        'movement_type',
        'quantity',
        'unit_cost',
        'reference',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    public function isPurchase(): bool
    {
        return $this->movement_type === 'purchase';
    }

    public function isSale(): bool
    {
        return $this->movement_type === 'sale';
    }

    public function isAdjustment(): bool
    {
        return $this->movement_type === 'adjustment';
    }

    public function isReturn(): bool
    {
        return $this->movement_type === 'return';
    }
}