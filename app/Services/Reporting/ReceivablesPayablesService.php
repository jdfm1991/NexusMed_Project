<?php

namespace App\Services\Reporting;

use App\Models\Finance\Payable;
use App\Models\Finance\Receivable;
use App\Models\Identity\Tenant;

final class ReceivablesPayablesService
{
    /**
     * Genera un resumen de CxC y CxP para un tenant.
     *
     * @param string $tenantId
     * @return array
     */
    public function generate(string $tenantId): array
    {
        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            throw new \RuntimeException("Tenant no encontrado: {$tenantId}");
        }

        // CxC
        $receivables = Receivable::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'partial', 'negotiation'])
            ->with('sourceParty')
            ->get();

        // CxP
        $payables = Payable::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'partial'])
            ->with('destinationParty')
            ->get();

        return [
            'report_type' => 'receivables_payables',
            'issuer' => [
                'rif' => $tenant->rif,
                'name' => $tenant->name,
            ],
            'receivables' => [
                'total' => $receivables->sum('balance'),
                'count' => $receivables->count(),
                'details' => $receivables->map(fn (Receivable $r) => [
                    'id' => $r->id,
                    'source_type' => $r->source_type,
                    'source_name' => $r->sourceParty?->name,
                    'document_id' => $r->document_id,
                    'original_amount' => (float) $r->original_amount,
                    'paid_amount' => (float) $r->paid_amount,
                    'balance' => (float) $r->balance,
                    'status' => $r->status,
                    'due_date' => $r->due_date?->toDateString(),
                ])->toArray(),
            ],
            'payables' => [
                'total' => $payables->sum('balance'),
                'count' => $payables->count(),
                'details' => $payables->map(fn (Payable $p) => [
                    'id' => $p->id,
                    'destination_type' => $p->destination_type,
                    'destination_name' => $p->destinationParty?->name,
                    'amount' => (float) $p->amount,
                    'paid_amount' => (float) $p->paid_amount,
                    'balance' => (float) $p->balance,
                    'status' => $p->status,
                ])->toArray(),
            ],
        ];
    }
}