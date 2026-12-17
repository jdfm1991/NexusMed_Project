<?php

namespace App\Models\Finance;

use App\Models\Billing\Document;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Parties\Party;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payable extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'finance.payables';

    protected $fillable = [
        'tenant_id',
        'destination_type',
        'destination_party_id',
        'source_document_id',
        'amount',
        'paid_amount',
        'balance',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance' => 'decimal:2',
        ];
    }

    public function destinationParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'destination_party_id');
    }

    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'source_document_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PayablePayment::class, 'payable_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isPartial(): bool
    {
        return $this->status === 'partial';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}