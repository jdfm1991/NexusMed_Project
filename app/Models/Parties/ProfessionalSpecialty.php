<?php

namespace App\Models\Parties;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfessionalSpecialty extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'parties.professional_specialties';

    protected $fillable = [
        'party_role_id',
        'specialty_id',
        'tenant_id',
    ];

    public function partyRole(): BelongsTo
    {
        return $this->belongsTo(PartyRole::class, 'party_role_id');
    }

    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class, 'specialty_id');
    }
}