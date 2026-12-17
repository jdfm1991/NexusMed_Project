<?php

namespace App\Services\Finance;

use App\Models\Finance\CashMovement;
use App\Models\Finance\CashSession;

final class CashSessionTotalsService
{
    /**
     * Calcula los totales esperados por forma de pago para una sesión.
     *
     * @param CashSession $session
     * @return array ['cash_ves' => 16500, 'transfer' => 5000, ...]
     */
    public function expectedTotals(CashSession $session): array
    {
        return CashMovement::withoutGlobalScopes()
            ->where('cash_session_id', $session->id)
            ->where('movement_type', 'in')
            ->selectRaw('payment_method, SUM(amount) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();
    }
}