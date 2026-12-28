<?php

namespace App\Models\Clinical;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Parties\Party;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Admission extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'clinical.admissions';

    protected $fillable = [
        'tenant_id',
        'admission_number',
        'patient_party_id',
        'treating_professional_party_id',
        'type',
        'status',
        'admission_date',
        'discharge_date',
        'created_by',
        'discharged_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'admission_date' => 'datetime',
            'discharge_date' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Party::class, 'patient_party_id');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(AdmissionCharge::class, 'admission_id');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(AdmissionDiagnosis::class, 'admission_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
    public function isDischarged(): bool
    {
        return $this->status === 'discharged';
    }
    public function isInvoiced(): bool
    {
        return $this->status === 'invoiced';
    }
    public function treatingProfessional(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Parties\Party::class, 'treating_professional_party_id');
    }
}
