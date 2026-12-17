<?php

namespace App\Actions\Finance;

use App\Models\Finance\CashAudit;
use App\Models\Finance\CashMovement;
use App\Models\Finance\CashSession;

final class AuditCashSessionAction
{
    /**
     * Registra el arqueo de una sesión de caja cerrada.
     *
     * @param CashSession $session Sesión en estado 'closed'
     * @param string $auditedBy Usuario que realiza el arqueo (supervisora)
     * @param array $auditData Datos del arqueo por forma de pago:
     *   [
     *     'cash_ves' => ['expected' => 16500, 'actual' => 16000, 'difference' => -500],
     *     'transfer' => ['expected' => 5000, 'actual' => 5000, 'difference' => 0],
     *     ...
     *   ]
     * @return CashAudit
     * @throws \RuntimeException Si la sesión no está cerrada
     */
    public function execute(CashSession $session, string $auditedBy, array $auditData): CashAudit
    {
        if (! $session->isClosed()) {
            throw new \RuntimeException("La sesión de caja debe estar cerrada para auditar (actual: {$session->status}).");
        }

        // Calcular la diferencia total
        $differenceTotal = collect($auditData)->sum('difference');

        // Crear el arqueo
        $audit = CashAudit::create([
            'tenant_id' => $session->tenant_id,
            'cash_session_id' => $session->id,
            'audited_by' => $auditedBy,
            'audit_data' => $auditData,
            'difference_total' => $differenceTotal,
        ]);

        // Cambiar el estado de la sesión a 'audited'
        $session->update(['status' => 'audited']);

        return $audit->fresh();
    }
}