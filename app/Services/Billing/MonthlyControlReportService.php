<?php

namespace App\Services\Billing;

use App\Models\Billing\Document;
use App\Models\Identity\Tenant;

final class MonthlyControlReportService
{
    /**
     * Genera el reporte mensual de números de control para un tenant y período.
     *
     * @param string $tenantId
     * @param string $period Formato YYYY-MM
     * @return array
     */
    public function generate(string $tenantId, string $period): array
    {
        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            throw new \RuntimeException("Tenant no encontrado: {$tenantId}");
        }

        [$year, $month] = explode('-', $period);

        $documents = Document::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'issued')
            ->whereYear('issue_date', $year)
            ->whereMonth('issue_date', $month)
            ->orderBy('issue_date')
            ->get();

        $summary = [
            'total_documents' => $documents->count(),
            'total_amount_ves' => $documents->sum('total'),
            'first_control_number' => $documents->first()?->control_number,
            'last_control_number' => $documents->last()?->control_number,
        ];

        return [
            'report_type' => 'monthly_control_numbers',
            'period' => $period,
            'issuer_rif' => $tenant->rif,
            'issuer_name' => $tenant->name,
            'documents' => $documents->map(fn (Document $doc) => [
                'control_number' => $doc->control_number,
                'document_number' => $doc->number,
                'series' => $doc->series,
                'document_type' => $doc->document_type,
                'issue_date' => $doc->issue_date?->toDateString(),
                'total' => (float) $doc->total,
                'currency' => $doc->currency,
                'status' => $doc->status,
            ])->toArray(),
            'summary' => $summary,
        ];
    }
}