<?php

namespace App\Models\Clinical;

use App\Models\Catalog\Cie10Chapter;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionDiagnosis extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'clinical.admission_diagnoses';

    protected $fillable = [
        'tenant_id',
        'admission_id',
        'cie10_chapter_id',
        'cie10_code',
        'description',
        'is_primary',
        'diagnosed_by',
        'treating_professional_party_id',
        'diagnosed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'diagnosed_at' => 'datetime',
        ];
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class, 'admission_id');
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Cie10Chapter::class, 'cie10_chapter_id');
    }

    public function treatingProfessional(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Parties\Party::class, 'treating_professional_party_id');
    }
}
