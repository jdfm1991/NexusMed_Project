<?php

namespace App\Models\Billing;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NumberingSequence extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'billing.numbering_sequences';

    protected $fillable = [
        'tenant_id',
        'document_type',
        'series',
        'next_number',
        'control_prefix',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'next_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Genera el siguiente número y lo incrementa.
     * Debe llamarse dentro de una transacción con bloqueo pesimista (D-83).
     */
    public function next(): string
    {
        $number = $this->next_number;
        $this->increment('next_number');

        return str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }
}