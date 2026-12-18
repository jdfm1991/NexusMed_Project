<?php

namespace App\Services\Reporting;

use App\Models\Finance\CashMovement;
use App\Models\Finance\CashSession;
use App\Models\Identity\Tenant;

final class CashClosingService
{
    /**
     * Genera un resumen de cierre de caja para una sesión.
     *
     * @param string $cashSessionId
     * @return array
     */
    public function generateForSession(string $cashSessionId): array
    {
        $session = CashSession::withoutGlobalScopes()
            ->with(['cashRegister', 'openedBy', 'closedBy', 'audit'])
            ->find($cashSessionId);

        if (! $session) {
            throw new \RuntimeException("Sesión de caja no encontrada: {$cashSessionId}");
        }

        $tenant = Tenant::find($session->tenant_id);

        // Movimientos de entrada por forma de pago
        $inMovements = CashMovement::withoutGlobalScopes()
            ->where('cash_session_id', $session->id)
            ->where('movement_type', 'in')
            ->get();

        // Movimientos de salida por forma de pago
        $outMovements = CashMovement::withoutGlobalScopes()
            ->where('cash_session_id', $session->id)
            ->where('movement_type', 'out')
            ->get();

        // Agrupar por forma de pago
        $inByMethod = $inMovements->groupBy('payment_method')->map(fn ($m) => $m->sum('amount'))->toArray();
        $outByMethod = $outMovements->groupBy('payment_method')->map(fn ($m) => $m->sum('amount'))->toArray();

        return [
            'report_type' => 'cash_closing',
            'session_id' => $session->id,
            'cash_register' => $session->cashRegister?->name,
            'opened_by' => $session->openedBy?->name,
            'opened_at' => $session->opened_at?->toIso8601String(),
            'closed_by' => $session->closedBy?->name,
            'closed_at' => $session->closed_at?->toIso8601String(),
            'status' => $session->status,
            'issuer' => [
                'rif' => $tenant?->rif,
                'name' => $tenant?->name,
            ],
            'in_movements' => [
                'total' => $inMovements->sum('amount'),
                'count' => $inMovements->count(),
                'by_payment_method' => $inByMethod,
            ],
            'out_movements' => [
                'total' => $outMovements->sum('amount'),
                'count' => $outMovements->count(),
                'by_payment_method' => $outByMethod,
            ],
            'net' => $inMovements->sum('amount') - $outMovements->sum('amount'),
            'audit' => $session->audit ? [
                'difference_total' => (float) $session->audit->difference_total,
                'audit_data' => $session->audit->audit_data,
                'audited_by' => $session->audit->auditedBy?->name,
            ] : null,
        ];
    }
}