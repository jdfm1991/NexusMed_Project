<?php

namespace App\Services\Reporting;

use App\Models\Billing\Document;
use App\Models\Identity\Tenant;

final class SalesBookService
{
    /**
     * Genera el Libro de Ventas para un tenant y período.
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

        // Documentos emitidos en el período (facturas, NC, ND)
        $documents = Document::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['issued', 'voided'])
            ->whereYear('issue_date', $year)
            ->whereMonth('issue_date', $month)
            ->orderBy('issue_date')
            ->orderBy('number')
            ->get();

        // Calcular totales por tipo de documento
        $invoices = $documents->where('document_type', 'invoice');
        $creditNotes = $documents->where('document_type', 'credit_note');
        $debitNotes = $documents->where('document_type', 'debit_note');

        $totalInvoices = $invoices->sum('total');
        $totalCreditNotes = $creditNotes->sum('total');
        $totalDebitNotes = $debitNotes->sum('total');

        $totalSubtotal = $documents->sum('subtotal');
        $totalTax = $documents->sum('tax_total');
        $totalGeneral = $totalInvoices - $totalCreditNotes + $totalDebitNotes;

        return [
            'report_type' => 'sales_book',
            'period' => $period,
            'issuer' => [
                'rif' => $tenant->rif,
                'name' => $tenant->name,
                'address' => $tenant->address,
            ],
            'documents' => $documents->map(fn (Document $doc) => [
                'id' => $doc->id,
                'document_type' => $doc->document_type,
                'issue_date' => $doc->issue_date?->toDateString(),
                'series' => $doc->series,
                'number' => $doc->number,
                'control_number' => $doc->control_number,
                'client_name' => $doc->client?->name,
                'client_rif' => $doc->client?->tax_id,
                'subtotal' => (float) $doc->subtotal,
                'tax_total' => (float) $doc->tax_total,
                'total' => (float) $doc->total,
                'currency' => $doc->currency,
                'exchange_rate' => (float) $doc->exchange_rate,
                'status' => $doc->status,
            ])->toArray(),
            'summary' => [
                'total_invoices' => $invoices->count(),
                'total_credit_notes' => $creditNotes->count(),
                'total_debit_notes' => $debitNotes->count(),
                'total_invoices_amount' => $totalInvoices,
                'total_credit_notes_amount' => $totalCreditNotes,
                'total_debit_notes_amount' => $totalDebitNotes,
                'total_subtotal' => $totalSubtotal,
                'total_tax' => $totalTax,
                'total_general' => $totalGeneral,
            ],
        ];
    }
}