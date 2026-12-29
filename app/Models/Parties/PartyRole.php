<?php

namespace App\Models\Parties;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Identity\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartyRole extends Model
{
    use HasUuids;
    use BelongsToTenant;
    use HasFactory;

    protected $table = 'parties.party_roles';

    protected $fillable = [
        'party_id',
        'tenant_id',
        'role',
        'is_active',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }


    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'party_id');
    }

    public function professionalSpecialties(): HasMany
    {
        return $this->hasMany(ProfessionalSpecialty::class, 'party_role_id');
    }

    public function isPatient(): bool
    {
        return $this->role === 'patient';
    }

    public function isProfessional(): bool
    {
        return $this->role === 'professional';
    }

    public function isInsurer(): bool
    {
        return $this->role === 'insurer';
    }
}
