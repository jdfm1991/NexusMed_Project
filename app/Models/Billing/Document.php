<?php

namespace App\Models\Billing;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Parties\Party;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Document extends Model
{
    use HasUuids;
    use BelongsToTenant;
    use HasFactory;

    protected $table = 'billing.documents';

    protected $fillable = [
        'tenant_id',
        'document_type',
        'status',
        'client_party_id',
        'patient_party_id',
        'admission_number',
        'series',
        'number',
        'control_number',
        'issue_date',
        'currency',
        'exchange_rate',
        'subtotal',
        'tax_total',
        'total',
        'related_document_id',
        'void_reason',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'datetime',
            'exchange_rate' => 'decimal:8',
            'subtotal' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'client_party_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DocumentLine::class, 'document_id');
    }

    public function fiscalSnapshot(): HasOne
    {
        return $this->hasOne(FiscalSnapshot::class, 'document_id');
    }

    public function printResponses(): HasMany
    {
        return $this->hasMany(PrintResponse::class, 'document_id');
    }


    public function relatedDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'related_document_id');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isIssued(): bool
    {
        return $this->status === 'issued';
    }

    public function isVoided(): bool
    {
        return $this->status === 'voided';
    }

    public function isContingency(): bool
    {
        return $this->status === 'contingency';
    }

    public function isInvoice(): bool
    {
        return $this->document_type === 'invoice';
    }

    public function isCreditNote(): bool
    {
        return $this->document_type === 'credit_note';
    }

    public function isDebitNote(): bool
    {
        return $this->document_type === 'debit_note';
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'patient_party_id');
    }
}
