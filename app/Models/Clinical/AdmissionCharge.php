<?php

namespace App\Models\Clinical;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionCharge extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'clinical.admission_charges';

    protected $fillable = [
        'tenant_id', 'admission_id', 'charge_type', 'service_id', 'product_id',
        'professional_party_id', 'distribution_rule_id', 'description',
        'quantity', 'unit_price_usd', 'unit_price_ves', 'tax_rate', 'tax_amount', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
            'unit_price_usd' => 'decimal:2',
            'unit_price_ves' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class, 'admission_id');
    }
}