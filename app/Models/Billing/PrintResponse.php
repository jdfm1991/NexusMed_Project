<?php

namespace App\Models\Billing;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintResponse extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'billing.print_responses';

    protected $fillable = [
        'tenant_id',
        'document_id',
        'request_payload',
        'response_payload',
        'status',
        'attempt',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'response_payload' => 'array',
            'attempt' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }
}