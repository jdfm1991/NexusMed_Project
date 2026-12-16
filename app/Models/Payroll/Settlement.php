<?php

namespace App\Models\Payroll;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Parties\Party;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Settlement extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'payroll.settlements';

    protected $fillable = [
        'tenant_id',
        'professional_party_id',
        'period_start',
        'period_end',
        'total_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'professional_party_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SettlementItem::class, 'settlement_id');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }


    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}