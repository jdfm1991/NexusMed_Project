<?php

namespace App\Actions\Finance;

use App\Models\Finance\CashRegister;
use App\Models\Finance\CashSession;

final class OpenCashSessionAction
{
    /**
     * Abre una nueva sesión de caja.
     *
     * @param string $tenantId
     * @param string $cashRegisterId
     * @param string $userId
     * @return CashSession
     * @throws \RuntimeException Si ya hay una sesión abierta en esa caja
     */
    public function execute(string $tenantId, string $cashRegisterId, string $userId): CashSession
    {
        // Verificar que no haya una sesión abierta en la misma caja
        $existing = CashSession::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('cash_register_id', $cashRegisterId)
            ->where('status', 'open')
            ->exists();

        if ($existing) {
            throw new \RuntimeException('Ya hay una sesión de caja abierta en esta caja.');
        }

        return CashSession::create([
            'tenant_id' => $tenantId,
            'cash_register_id' => $cashRegisterId,
            'opened_by' => $userId,
            'opened_at' => now(),
            'status' => 'open',
        ]);
    }
}