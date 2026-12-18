<?php

namespace App\Services\Reporting;

use App\Models\Billing\Document;
use App\Models\Finance\PayablePayment;
use App\Models\Finance\ReceivablePayment;
use App\Models\Inventory\StockMovement;
use App\Models\Payroll\Fee;
use App\Models\Payroll\Settlement;
use App\Models\Reporting\AuditEvent;
use Illuminate\Support\Str;

final class AuditService
{
    /**
     * Registra un evento de auditoría genérico.
     *
     * @param string $action Acción (ej. 'invoice.issued', 'payment.registered')
     * @param string $entityType Tipo de entidad (ej. 'document', 'receivable')
     * @param string|null $entityId ID de la entidad afectada
     * @param array $payload Datos adicionales del evento
     * @param string|null $tenantId Tenant (si no se pasa, usa session('current_tenant_id'))
     * @param string|null $actorUserId Usuario que ejecutó (si no se pasa, usa auth()->id())
     * @return AuditEvent
     */
    public static function log(
        string $action,
        string $entityType,
        ?string $entityId = null,
        array $payload = [],
        ?string $tenantId = null,
        ?string $actorUserId = null,
    ): AuditEvent {
        return AuditEvent::create([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId ?? session('current_tenant_id'),
            'actor_user_id' => $actorUserId ?? auth()->id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'payload' => $payload,
            'created_at' => now(),
        ]);
    }

    public static function logInvoiceIssued(Document $document): AuditEvent
    {
        return self::log(
            'invoice.issued',
            'document',
            $document->id,
            [
                'document_type' => $document->document_type,
                'number' => $document->number,
                'control_number' => $document->control_number,
                'total' => (float) $document->total,
                'currency' => $document->currency,
                'client_party_id' => $document->client_party_id,
            ],
            $document->tenant_id,
        );
    }

    public static function logInvoiceVoided(Document $invoice, Document $creditNote): AuditEvent
    {
        return self::log(
            'invoice.voided',
            'document',
            $invoice->id,
            [
                'credit_note_id' => $creditNote->id,
                'credit_note_number' => $creditNote->number,
                'void_reason' => $invoice->void_reason,
                'total' => (float) $invoice->total,
            ],
            $invoice->tenant_id,
        );
    }

    public static function logPaymentRegistered(ReceivablePayment $payment): AuditEvent
    {
        return self::log(
            'payment.registered',
            'receivable_payment',
            $payment->id,
            [
                'receivable_id' => $payment->receivable_id,
                'amount' => (float) $payment->amount,
                'exchange_rate' => (float) $payment->exchange_rate,
                'cash_movement_id' => $payment->cash_movement_id,
            ],
            $payment->tenant_id,
        );
    }

    public static function logPayablePaymentRegistered(PayablePayment $payment): AuditEvent
    {
        return self::log(
            'payable_payment.registered',
            'payable_payment',
            $payment->id,
            [
                'payable_id' => $payment->payable_id,
                'amount' => (float) $payment->amount,
                'exchange_rate' => (float) $payment->exchange_rate,
                'cash_movement_id' => $payment->cash_movement_id,
            ],
            $payment->tenant_id,
        );
    }

    public static function logStockMovement(StockMovement $movement): AuditEvent
    {
        return self::log(
            'stock.movement',
            'stock_movement',
            $movement->id,
            [
                'stock_item_id' => $movement->stock_item_id,
                'movement_type' => $movement->movement_type,
                'quantity' => (float) $movement->quantity,
                'unit_cost' => $movement->unit_cost ? (float) $movement->unit_cost : null,
                'reference' => $movement->reference,
            ],
            $movement->tenant_id,
        );
    }

    public static function logFeeGenerated(Fee $fee): AuditEvent
    {
        return self::log(
            'fee.generated',
            'fee',
            $fee->id,
            [
                'document_id' => $fee->document_id,
                'professional_party_id' => $fee->professional_party_id,
                'component_type' => $fee->component_type,
                'percentage' => (float) $fee->percentage,
                'amount_ves' => (float) $fee->amount_ves,
                'amount_usd' => (float) $fee->amount_usd,
            ],
            $fee->tenant_id,
        );
    }

    public static function logSettlementPaid(Settlement $settlement): AuditEvent
    {
        return self::log(
            'settlement.paid',
            'settlement',
            $settlement->id,
            [
                'professional_party_id' => $settlement->professional_party_id,
                'total_amount' => (float) $settlement->total_amount,
                'period_start' => $settlement->period_start?->toDateString(),
                'period_end' => $settlement->period_end?->toDateString(),
            ],
            $settlement->tenant_id,
        );
    }

    public static function logRoleAssigned(string $userId, string $roleId, ?string $tenantId, string $scope): AuditEvent
    {
        return self::log(
            'role.assigned',
            'role_assignment',
            null,
            [
                'user_id' => $userId,
                'role_id' => $roleId,
                'scope' => $scope,
            ],
            $tenantId,
        );
    }
}