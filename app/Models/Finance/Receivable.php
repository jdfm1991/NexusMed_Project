<?php

namespace App\Models\Finance;

use App\Models\Billing\Document;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Parties\Party;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receivable extends Model
{
    use HasUuids;
    use BelongsToTenant;
    use HasFactory;

    protected $table = 'finance.receivables';

    protected $fillable = [
        'tenant_id',
        'source_type',
        'source_party_id',
        'document_id',
        'original_amount',
        'paid_amount',
        'balance',
        'status',
        'due_date',
    ];

    protected function casts(): array
    {
        return [
            'original_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function sourceParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'source_party_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ReceivablePayment::class, 'receivable_id');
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

    public function isInNegotiation(): bool
    {
        return $this->status === 'negotiation';
    }

    public function isUncollectible(): bool
    {
        return $this->status === 'uncollectible';
    }
}