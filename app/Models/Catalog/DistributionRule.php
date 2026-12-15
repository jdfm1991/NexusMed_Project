<?php

namespace App\Models\Catalog;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Parties\Party;
use App\Models\Parties\Specialty;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistributionRule extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'catalog.distribution_rules';

    protected $fillable = [
        'tenant_id',
        'service_id',
        'component_type',
        'specialty_id',
        'professional_party_id',
        'percentage',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class, 'specialty_id');
    }

    public function professionalParty(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'professional_party_id');
    }
}