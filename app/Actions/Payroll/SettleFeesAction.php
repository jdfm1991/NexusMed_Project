<?php

namespace App\Actions\Payroll;

use App\Models\Payroll\Fee;
use App\Models\Payroll\Settlement;
use App\Models\Payroll\SettlementItem;
use Illuminate\Support\Facades\DB;

final class SettleFeesAction
{
    /**
     * Liquida los honorarios pendientes de un profesional en un período.
     *
     * @param string $tenantId
     * @param string $professionalPartyId
     * @param string $periodStart Fecha inicio (Y-m-d)
     * @param string $periodEnd Fecha fin (Y-m-d)
     * @return Settlement
     * @throws \RuntimeException Si no hay honorarios pendientes o ya existe una liquidación en el período
     */
    public function execute(
        string $tenantId,
        string $professionalPartyId,
        string $periodStart,
        string $periodEnd,
    ): Settlement {
        // 1. Verificar que no exista una liquidación en el mismo período para el profesional
        $existing = Settlement::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('professional_party_id', $professionalPartyId)
            ->where('period_start', $periodStart)
            ->where('period_end', $periodEnd)
            ->whereIn('status', ['draft', 'confirmed'])
            ->exists();

        if ($existing) {
            throw new \RuntimeException('Ya existe una liquidación en borrador o confirmada para este profesional en el mismo período.');
        }

        // 2. Buscar los Fee pendientes del profesional en el período
        $fees = Fee::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('professional_party_id', $professionalPartyId)
            ->where('status', 'pending')
            ->whereBetween('created_at', [$periodStart . ' 00:00:00', $periodEnd . ' 23:59:59'])
            ->get();

        if ($fees->isEmpty()) {
            throw new \RuntimeException('No hay honorarios pendientes para liquidar en este período.');
        }

        return DB::transaction(function () use ($tenantId, $professionalPartyId, $periodStart, $periodEnd, $fees) {
            // 3. Crear la liquidación
            $settlement = Settlement::create([
                'tenant_id' => $tenantId,
                'professional_party_id' => $professionalPartyId,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'total_amount' => $fees->sum('amount_ves'),
                'status' => 'draft',
            ]);

            // 4. Crear los items y marcar los Fee como 'settled'
            foreach ($fees as $fee) {
                SettlementItem::create([
                    'tenant_id' => $tenantId,
                    'settlement_id' => $settlement->id,
                    'fee_id' => $fee->id,
                ]);

                $fee->update(['status' => 'settled']);
            }

            \App\Services\Reporting\AuditService::logSettlementPaid($settlement);

            return $settlement->fresh();
        });
    }
}
