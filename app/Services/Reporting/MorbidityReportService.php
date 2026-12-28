<?php

namespace App\Services\Reporting;

use App\Models\Clinical\AdmissionDiagnosis;
use App\Models\Identity\Tenant;

final class MorbidityReportService
{
    /**
     * Grupos etarios estándar para reportes de morbilidad.
     */
    private const AGE_GROUPS = [
        '0-4' => [0, 4],
        '5-9' => [5, 9],
        '10-14' => [10, 14],
        '15-19' => [15, 19],
        '20-24' => [20, 24],
        '25-29' => [25, 29],
        '30-34' => [30, 34],
        '35-39' => [35, 39],
        '40-44' => [40, 44],
        '45-49' => [45, 49],
        '50-54' => [50, 54],
        '55-59' => [55, 59],
        '60-64' => [60, 64],
        '65+' => [65, 200],
    ];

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
            ->with(['admission.patient', 'chapter', 'treatingProfessional']);

        if ($admissionType) {
            $query->whereHas('admission', function ($q) use ($admissionType) {
                $q->where('type', $admissionType);
            });
        }

        $diagnoses = $query->get();

        // 1. Agrupar por capítulo CIE-10
        $byChapter = $diagnoses->groupBy('cie10_chapter_id')->map(function ($group, $chapterId) {
            $chapter = $group->first()->chapter;

            return [
                'chapter_id' => $chapterId,
                'chapter_code' => $chapter?->code,
                'chapter_name' => $chapter?->name,
                'total' => $group->count(),
                'primary_count' => $group->where('is_primary', true)->count(),
                'secondary_count' => $group->where('is_primary', false)->count(),
                'diagnoses' => $group->map(fn(AdmissionDiagnosis $d) => $this->formatDiagnosis($d))->toArray(),
            ];
        })->values()->toArray();

        usort($byChapter, fn($a, $b) => $b['total'] <=> $a['total']);

        // 2. Agrupar por grupo etario y sexo
        $byAgeGroupAndSex = $this->groupByAgeAndSex($diagnoses);

        // 3. Agrupar por médico tratante
        $byTreatingProfessional = $diagnoses->groupBy('treating_professional_party_id')->map(function ($group, $professionalId) {
            $professional = $group->first()->treatingProfessional;

            return [
                'professional_id' => $professionalId,
                'professional_name' => $professional?->name ?? 'Sin médico tratante',
                'total' => $group->count(),
                'primary_count' => $group->where('is_primary', true)->count(),
            ];
        })->values()->toArray();

        usort($byTreatingProfessional, fn($a, $b) => $b['total'] <=> $a['total']);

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
            'by_age_group_and_sex' => $byAgeGroupAndSex,
            'by_treating_professional' => $byTreatingProfessional,
        ];
    }

    private function formatDiagnosis(AdmissionDiagnosis $d): array
    {
        $patient = $d->admission?->patient;

        return [
            'id' => $d->id,
            'admission_id' => $d->admission_id,
            'admission_number' => $d->admission?->admission_number,
            'admission_type' => $d->admission?->type,
            'patient_name' => $patient?->name,
            'patient_birth_date' => $patient?->birth_date?->toDateString(),
            'patient_age' => $patient?->birth_date ? $patient->birth_date->age : null,
            'patient_sex' => $patient?->sex,
            'treating_professional_name' => $d->treatingProfessional?->name,
            'cie10_code' => $d->cie10_code,
            'description' => $d->description,
            'is_primary' => $d->is_primary,
            'diagnosed_at' => $d->diagnosed_at?->toIso8601String(),
            'diagnosed_by' => $d->diagnosed_by,
        ];
    }

    private function groupByAgeAndSex($diagnoses): array
    {
        $result = [];

        foreach (self::AGE_GROUPS as $label => [$min, $max]) {
            $result[$label] = [
                'age_group' => $label,
                'male' => 0,
                'female' => 0,
                'other' => 0,
                'unknown' => 0,
                'total' => 0,
            ];
        }

        // Grupo para pacientes sin fecha de nacimiento
        $result['unknown'] = [
            'age_group' => 'Desconocido',
            'male' => 0,
            'female' => 0,
            'other' => 0,
            'unknown' => 0,
            'total' => 0,
        ];

        foreach ($diagnoses as $diagnosis) {
            $patient = $diagnosis->admission?->patient;
            $age = $patient?->birth_date ? $patient->birth_date->age : null;
            $sex = $patient?->sex ?? 'unknown';

            if ($age === null) {
                $result['unknown']['unknown']++;
                $result['unknown']['total']++;
                continue;
            }

            foreach (self::AGE_GROUPS as $label => [$min, $max]) {
                if ($age >= $min && $age <= $max) {
                    $result[$label][$sex] = ($result[$label][$sex] ?? 0) + 1;
                    $result[$label]['total']++;
                    break;
                }
            }
        }

        return array_values($result);
    }
}
