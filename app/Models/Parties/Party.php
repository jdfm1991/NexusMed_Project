<?php

namespace App\Models\Parties;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Party extends Model
{
    use HasUuids;
    use SoftDeletes;
    use HasFactory;

    protected $table = 'parties.parties';

    protected $fillable = [
        'type',
        'name',
        'tax_id',
        'tax_id_type',
        'birth_date',
        'sex',
        'email',
        'phone',
        'address',
        'metadata',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'is_active' => 'boolean',
            'birth_date' => 'date',
        ];
    }

    public function partyRoles(): HasMany
    {
        return $this->hasMany(PartyRole::class, 'party_id');
    }

    public function isPerson(): bool
    {
        return $this->type === 'person';
    }

    public function isOrganization(): bool
    {
        return $this->type === 'organization';
    }
}
