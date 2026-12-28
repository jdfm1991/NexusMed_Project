<?php

namespace App\Actions\Clinical;

use App\Models\Clinical\Admission;
use App\Models\Clinical\AdmissionDiagnosis;

final class RegisterDiagnosisAction
{
    public function execute(Admission $admission, array $data): AdmissionDiagnosis
    {
        if (! $admission->isOpen()) {
            throw new \RuntimeException('Solo se pueden registrar diagnósticos en ingresos abiertos.');
        }

        // Si es diagnóstico principal, desmarcar los demás
        if (! empty($data['is_primary'])) {
            AdmissionDiagnosis::where('admission_id', $admission->id)
                ->update(['is_primary' => false]);
        }

        return AdmissionDiagnosis::create([
            'tenant_id' => $admission->tenant_id,
            'admission_id' => $admission->id,
            'cie10_chapter_id' => $data['cie10_chapter_id'],
            'cie10_code' => $data['cie10_code'] ?? null,
            'description' => $data['description'],
            'is_primary' => $data['is_primary'] ?? false,
            'diagnosed_by' => auth()->id(),
            'treating_professional_party_id' => $data['treating_professional_party_id'] ?? null,
            'diagnosed_at' => now(),
        ]);
    }
}
