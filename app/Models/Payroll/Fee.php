<?php

namespace App\Models\Payroll;

use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Parties\Party;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fee extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'payroll.fees';

    protected $fillable = [
        'tenant_id',
        'document_id',
        'document_line_id',
        'professional_party_id',
        'component_type',
        'percentage',
        'amount_ves',
        'amount_usd',
        'exchange_rate',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:2',
            'amount_ves' => 'decimal:2',
            'amount_usd' => 'decimal:2',
            'exchange_rate' => 'decimal:8',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function documentLine(): BelongsTo
    {
        return $this->belongsTo(DocumentLine::class, 'document_line_id');
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'professional_party_id');
    }

    public function settlementItems(): HasMany
    {
        return $this->hasMany(SettlementItem::class, 'fee_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSettled(): bool
    {
        return $this->status === 'settled';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}