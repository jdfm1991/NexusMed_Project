<?php

namespace App\Actions\Finance;

use App\Models\Finance\CashMovement;
use App\Models\Finance\CashSession;
use App\Models\Finance\Payable;
use App\Models\Finance\PayablePayment;
use Illuminate\Support\Facades\DB;

final class RegisterPayablePaymentAction
{
    /**
     * Registra un pago sobre una CxP, creando el CashMovement de salida.
     *
     * @param Payable $payable CxP a pagar
     * @param float $amount Monto del pago
     * @param string $paymentMethod Forma de pago (cash_ves, cash_usd, transfer, pos, other)
     * @param string $currency Moneda del pago (VES o USD)
     * @param float $exchangeRate Tasa de cambio aplicada
     * @param string|null $reference Referencia del pago
     * @return PayablePayment
     * @throws \RuntimeException Si no hay sesión de caja abierta o el monto excede el saldo
     */
    public function execute(
        Payable $payable,
        float $amount,
        string $paymentMethod,
        string $currency = 'VES',
        float $exchangeRate = 1.0,
        ?string $reference = null,
    ): PayablePayment {
        // 1. Validar que el monto no exceda el saldo
        if ($amount > $payable->balance) {
            throw new \RuntimeException("El monto del pago ({$amount}) excede el saldo de la CxP ({$payable->balance}).");
        }

        // 2. Buscar una sesión de caja abierta para el tenant
        $cashSession = CashSession::withoutGlobalScopes()
            ->where('tenant_id', $payable->tenant_id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if (! $cashSession) {
            throw new \RuntimeException('No hay una sesión de caja abierta. Abre una caja antes de registrar pagos.');
        }

        return DB::transaction(function () use ($payable, $amount, $paymentMethod, $currency, $exchangeRate, $reference, $cashSession) {
            // 3. Crear el movimiento de caja (salida)
            $cashMovement = CashMovement::create([
                'tenant_id' => $payable->tenant_id,
                'cash_session_id' => $cashSession->id,
                'movement_type' => 'out',
                'payment_method' => $paymentMethod,
                'amount' => $amount,
                'currency' => $currency,
                'exchange_rate' => $exchangeRate,
                'reference' => $reference,
            ]);

            // 4. Crear el pago de la CxP
            $payment = PayablePayment::create([
                'tenant_id' => $payable->tenant_id,
                'payable_id' => $payable->id,
                'cash_movement_id' => $cashMovement->id,
                'amount' => $amount,
                'exchange_rate' => $exchangeRate,
            ]);

            \App\Services\Reporting\AuditService::logPayablePaymentRegistered($payment);

            // 5. Actualizar el saldo y estado de la CxP
            $newPaid = $payable->paid_amount + $amount;
            $newBalance = $payable->balance - $amount;

            $payable->update([
                'paid_amount' => $newPaid,
                'balance' => $newBalance,
                'status' => $newBalance <= 0 ? 'paid' : 'partial',
            ]);

            return $payment->fresh();
        });
    }
}
