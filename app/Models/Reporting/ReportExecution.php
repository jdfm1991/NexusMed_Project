<?php

namespace App\Models\Reporting;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Identity\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportExecution extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'reporting.report_executions';

    protected $fillable = [
        'tenant_id',
        'report_code',
        'parameters',
        'executed_by',
    ];

    protected function casts(): array
    {
        return [
            'parameters' => 'array',
        ];
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }
}