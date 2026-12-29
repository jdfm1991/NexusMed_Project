<?php

namespace App\Models\Billing;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Catalog\Product;
use App\Models\Catalog\Service;
use App\Models\Parties\Party;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentLine extends Model
{
    use HasUuids;
    use BelongsToTenant;
    use HasFactory;

    protected $table = 'billing.document_lines';

    protected $fillable = [
        'tenant_id',
        'document_id',
        'line_type',
        'service_id',
        'product_id',
        'professional_party_id',
        'description',
        'quantity',
        'unit_price_usd',
        'unit_price_ves',
        'tax_rate',
        'tax_amount',
        'line_total',
        'distribution_rule_id',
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

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'professional_party_id');
    }

    public function isClinicIncome(): bool
    {
        return $this->line_type === 'clinic_income';
    }

    public function isProfessionalFee(): bool
    {
        return $this->line_type === 'professional_fee';
    }

    public function distributionRule(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Catalog\DistributionRule::class, 'distribution_rule_id');
    }
}
