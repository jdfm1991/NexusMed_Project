<?php

namespace App\Actions\Finance;

use App\Models\Finance\CashMovement;
use App\Models\Finance\CashSession;
use App\Models\Finance\Receivable;
use App\Models\Finance\ReceivablePayment;
use Illuminate\Support\Facades\DB;

final class RegisterPaymentAction
{
    /**
     * Registra un cobro sobre una CxC.
     *
     * @param Receivable $receivable CxC a cobrar
     * @param float $amount Monto del cobro (en la moneda indicada)
     * @param string $paymentMethod Forma de pago (cash_ves, cash_usd, transfer, pos, cashea, other)
     * @param string $currency Moneda del cobro (VES o USD)
     * @param float $exchangeRate Tasa de cambio aplicada (Bs/USD)
     * @param string|null $reference Referencia del cobro (número de transferencia, etc.)
     * @return ReceivablePayment
     * @throws \RuntimeException Si no hay sesión de caja abierta o el monto excede el saldo
     */
    public function execute(
        Receivable $receivable,
        float $amount,
        string $paymentMethod,
        string $currency = 'VES',
        float $exchangeRate = 1.0,
        ?string $reference = null,
    ): ReceivablePayment {
        // 1. Validar que el monto no exceda el saldo
        if ($amount > $receivable->balance) {
            throw new \RuntimeException("El monto del cobro ({$amount}) excede el saldo de la CxC ({$receivable->balance}).");
        }

        // 2. Buscar una sesión de caja abierta para el tenant
        $cashSession = CashSession::withoutGlobalScopes()
            ->where('tenant_id', $receivable->tenant_id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if (! $cashSession) {
            throw new \RuntimeException('No hay una sesión de caja abierta. Abre una caja antes de registrar cobros.');
        }

        if ($exchangeRate <= 0) {
            $exchangeRate = app(\App\Services\Catalog\ExchangeRateService::class)->resolve('USD', now()->toDateString());
        }

        return DB::transaction(function () use ($receivable, $amount, $paymentMethod, $currency, $exchangeRate, $reference, $cashSession) {
            // 3. Crear el movimiento de caja
            $cashMovement = CashMovement::create([
                'tenant_id' => $receivable->tenant_id,
                'cash_session_id' => $cashSession->id,
                'movement_type' => 'in',
                'payment_method' => $paymentMethod,
                'amount' => $amount,
                'currency' => $currency,
                'exchange_rate' => $exchangeRate,
                'reference' => $reference,
            ]);

            // 4. Crear el pago de la CxC
            $payment = ReceivablePayment::create([
                'tenant_id' => $receivable->tenant_id,
                'receivable_id' => $receivable->id,
                'cash_movement_id' => $cashMovement->id,
                'amount' => $amount,
                'exchange_rate' => $exchangeRate,
            ]);

            \App\Services\Reporting\AuditService::logPaymentRegistered($payment);

            // 5. Actualizar el saldo y estado de la CxC
            $newPaid = $receivable->paid_amount + $amount;
            $newBalance = $receivable->balance - $amount;

            $receivable->update([
                'paid_amount' => $newPaid,
                'balance' => $newBalance,
                'status' => $newBalance <= 0 ? 'paid' : 'partial',
            ]);

            $receivable = Receivable::withoutGlobalScopes()
                ->where('id', $receivable->id)
                ->lockForUpdate()  // ← Bloqueo pesimista
                ->first();

            return $payment->fresh();
        });
    }
}
