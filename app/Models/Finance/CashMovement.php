<?php

namespace App\Models\Finance;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'finance.cash_movements';

    protected $fillable = [
        'tenant_id',
        'cash_session_id',
        'movement_type',
        'payment_method',
        'amount',
        'currency',
        'exchange_rate',
        'reference',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'exchange_rate' => 'decimal:8',
        ];
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class, 'cash_session_id');
    }

    public function isIn(): bool
    {
        return $this->movement_type === 'in';
    }

    public function isOut(): bool
    {
        return $this->movement_type === 'out';
    }
}