<?php

namespace App\Models\Billing;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FiscalSnapshot extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'billing.fiscal_snapshots';

    protected $fillable = [
        'tenant_id',
        'document_id',
        'issuer_data',
        'client_data',
        'exchange_rate',
        'tax_data',
        'mock_response',
    ];

    protected function casts(): array
    {
        return [
            'issuer_data' => 'array',
            'client_data' => 'array',
            'exchange_rate' => 'decimal:8',
            'tax_data' => 'array',
            'mock_response' => 'array',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }
}