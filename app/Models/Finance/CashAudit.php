<?php

namespace App\Models\Finance;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Identity\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashAudit extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'finance.cash_audits';

    protected $fillable = [
        'tenant_id',
        'cash_session_id',
        'audited_by',
        'audit_data',
        'difference_total',
    ];

    protected function casts(): array
    {
        return [
            'audit_data' => 'array',
            'difference_total' => 'decimal:2',
        ];
    }

    public function cashSession(): BelongsTo
    {
        return $this->belongsTo(CashSession::class, 'cash_session_id');
    }

    public function auditedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'audited_by');
    }
}