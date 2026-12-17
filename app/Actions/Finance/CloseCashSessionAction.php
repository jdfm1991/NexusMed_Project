<?php

namespace App\Actions\Finance;

use App\Models\Finance\CashMovement;
use App\Models\Finance\CashSession;

final class CloseCashSessionAction
{
    /**
     * Cierra una sesión de caja abierta.
     *
     * @param CashSession $session
     * @param string $userId Usuario que cierra la caja
     * @return CashSession
     * @throws \RuntimeException Si la sesión no está abierta
     */
    public function execute(CashSession $session, string $userId): CashSession
    {
        if (! $session->isOpen()) {
            throw new \RuntimeException("La sesión de caja no está abierta (actual: {$session->status}).");
        }

        // Calcular totales por forma de pago (para referencia)
        $totals = CashMovement::withoutGlobalScopes()
            ->where('cash_session_id', $session->id)
            ->where('movement_type', 'in')
            ->selectRaw('payment_method, SUM(amount) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        $session->update([
            'closed_by' => $userId,
            'closed_at' => now(),
            'status' => 'closed',
        ]);

        return $session->fresh();
    }
}