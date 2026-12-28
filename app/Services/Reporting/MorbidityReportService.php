<?php

namespace App\Services\Reporting;

use App\Models\Clinical\AdmissionDiagnosis;
use App\Models\Identity\Tenant;

final class MorbidityReportService
{
    /**
     * Genera el reporte de morbilidad para un tenant y período.
     *
     * @param string $tenantId
     * @param string $period Formato YYYY-MM
     * @param string|null $admissionType Filtrar por tipo de ingreso (ambulatory, hospitalization, emergency)
     * @return array
     */
    public function generate(string $tenantId, string $period, ?string $admissionType = null): array
    {
        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            throw new \RuntimeException("Tenant no encontrado: {$tenantId}");
        }

        [$year, $month] = explode('-', $period);

        $query = AdmissionDiagnosis::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereYear('diagnosed_at', $year)
            ->whereMonth('diagnosed_at', $month)
            ->with(['admission.patient', 'chapter']);

        if ($admissionType) {
            $query->whereHas('admission', function ($q) use ($admissionType) {
                $q->where('type', $admissionType);
            });
        }

        $diagnoses = $query->get();

        // Agrupar por capítulo CIE-10
        $byChapter = $diagnoses->groupBy('cie10_chapter_id')->map(function ($group, $chapterId) {
            $chapter = $group->first()->chapter;

            return [
                'chapter_id' => $chapterId,
                'chapter_code' => $chapter?->code,
                'chapter_name' => $chapter?->name,
                'total' => $group->count(),
                'primary_count' => $group->where('is_primary', true)->count(),
                'secondary_count' => $group->where('is_primary', false)->count(),
                'diagnoses' => $group->map(fn(AdmissionDiagnosis $d) => [
                    'id' => $d->id,
                    'admission_id' => $d->admission_id,
                    'admission_number' => $d->admission?->admission_number,
                    'admission_type' => $d->admission?->type,
                    'patient_name' => $d->admission?->patient?->name,
                    'patient_birth_date' => $d->admission?->patient?->birth_date?->toDateString(),
                    'patient_age' => $d->admission?->patient?->birth_date
                        ? $d->admission->patient->birth_date->age
                        : null,
                    'patient_sex' => $d->admission?->patient?->sex,
                    'treating_professional_name' => $d->treatingProfessional?->name,
                    'cie10_code' => $d->cie10_code,
                    'description' => $d->description,
                    'is_primary' => $d->is_primary,
                    'diagnosed_at' => $d->diagnosed_at?->toIso8601String(),
                    'diagnosed_by' => $d->diagnosed_by,
                ])->toArray(),
            ];
        })->values()->toArray();

        // Ordenar por total descendente
        usort($byChapter, fn($a, $b) => $b['total'] <=> $a['total']);

        return [
            'report_type' => 'morbidity',
            'period' => $period,
            'admission_type' => $admissionType,
            'issuer' => [
                'rif' => $tenant->rif,
                'name' => $tenant->name,
            ],
            'summary' => [
                'total_diagnoses' => $diagnoses->count(),
                'total_primary' => $diagnoses->where('is_primary', true)->count(),
                'total_secondary' => $diagnoses->where('is_primary', false)->count(),
                'total_chapters' => count($byChapter),
            ],
            'by_chapter' => $byChapter,
        ];
    }
}
