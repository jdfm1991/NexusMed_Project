<?php

namespace App\Models\Catalog;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasUuids;
    use BelongsToTenant;
    use SoftDeletes;
    use HasFactory;

    protected $table = 'catalog.services';

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'description',
        'category_id',
        'unit_id',
        'price_usd',
        'tax_classification',
        'concept_type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_usd' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function distributionRules(): HasMany
    {
        return $this->hasMany(DistributionRule::class, 'service_id');
    }

    public function isMedicalService(): bool
    {
        return $this->concept_type === 'medical_service';
    }

    public function isAdministrativeFee(): bool
    {
        return $this->concept_type === 'administrative_fee';
    }

    public function isLease(): bool
    {
        return $this->concept_type === 'lease';
    }

    public function isTaxed(): bool
    {
        return $this->tax_classification === 'taxed';
    }

    public function isExempt(): bool
    {
        return $this->tax_classification === 'exempt';
    }
}