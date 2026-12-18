<?php

namespace App\Services\Reporting;

use App\Models\Billing\Document;
use App\Models\Identity\Tenant;

final class SalesByPeriodService
{
    /**
     * Genera un resumen de ventas agrupadas por día, semana o mes.
     *
     * @param string $tenantId
     * @param string $dateFrom Fecha inicio (Y-m-d)
     * @param string $dateTo Fecha fin (Y-m-d)
     * @param string $groupBy day | week | month
     * @return array
     */
    public function generate(string $tenantId, string $dateFrom, string $dateTo, string $groupBy = 'day'): array
    {
        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            throw new \RuntimeException("Tenant no encontrado: {$tenantId}");
        }

        $documents = Document::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('status', 'issued')
            ->whereBetween('issue_date', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->orderBy('issue_date')
            ->get();

        // Agrupar según el parámetro
        $grouped = $documents->groupBy(function (Document $doc) use ($groupBy) {
            return match ($groupBy) {
                'week' => $doc->issue_date->format('o-W'),
                'month' => $doc->issue_date->format('Y-m'),
                default => $doc->issue_date->format('Y-m-d'),
            };
        });

        $rows = $grouped->map(function ($docs, $key) {
            return [
                'period' => $key,
                'total_invoices' => $docs->where('document_type', 'invoice')->count(),
                'total_amount' => $docs->sum('total'),
                'total_subtotal' => $docs->sum('subtotal'),
                'total_tax' => $docs->sum('tax_total'),
            ];
        })->values()->toArray();

        return [
            'report_type' => 'sales_by_period',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'group_by' => $groupBy,
            'issuer' => [
                'rif' => $tenant->rif,
                'name' => $tenant->name,
            ],
            'rows' => $rows,
            'summary' => [
                'total_documents' => $documents->count(),
                'total_amount' => $documents->sum('total'),
                'total_subtotal' => $documents->sum('subtotal'),
                'total_tax' => $documents->sum('tax_total'),
            ],
        ];
    }
}