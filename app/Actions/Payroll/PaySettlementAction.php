<?php

namespace App\Actions\Payroll;

use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Identity\Tenant;
use App\Models\Payroll\Fee;
use App\Models\Payroll\Settlement;
use App\Services\Billing\MockPrinterService;
use Illuminate\Support\Facades\DB;

final class PaySettlementAction
{
    public function __construct(
        private readonly MockPrinterService $printer,
    ) {}

    /**
     * Paga una liquidación confirmada: emite la factura administrativa al médico
     * y marca los honorarios como pagados.
     *
     * @param Settlement $settlement Liquidación en estado 'confirmed'
     * @return Settlement
     * @throws \RuntimeException Si la liquidación no está confirmada
     */
    public function execute(Settlement $settlement): Settlement
    {
        // 1. Validar que la liquidación esté confirmada
        if ($settlement->status !== 'confirmed') {
            throw new \RuntimeException("La liquidación debe estar en estado 'confirmed' para pagar (actual: {$settlement->status}).");
        }

        return DB::transaction(function () use ($settlement) {
            // 2. Obtener el porcentaje de retención administrativa del tenant
            $tenant = Tenant::find($settlement->tenant_id);
            $retentionPercentage = $tenant->settings['administrative_retention_percentage'] ?? 10;

            // 3. Calcular la retención
            $totalHonorarios = (float) $settlement->total_amount;
            $retencion = round($totalHonorarios * ($retentionPercentage / 100), 2);

            // 4. Emitir la factura administrativa al médico (D-99)
            $facturaAdministrativa = $this->emitAdministrativeInvoice(
                $settlement,
                $tenant,
                $retencion,
                $retentionPercentage
            );

            // 5. Calcular el neto a pagar
            $neto = $totalHonorarios - $retencion;

            // 6. Marcar la liquidación como 'paid'
            $settlement->update(['status' => 'paid']);

            // 7. Marcar los Fee como 'paid'
            $feeIds = $settlement->items()->pluck('fee_id');
            Fee::withoutGlobalScopes()
                ->whereIn('id', $feeIds)
                ->update(['status' => 'paid']);

            // 8. Registrar el pago neto en FINANCE (pendiente hasta Sprint 6)
            $this->registerPayableToProfessional($settlement, $neto, $tenant);

            return $settlement->fresh();
        });
    }

    private function emitAdministrativeInvoice(
        Settlement $settlement,
        Tenant $tenant,
        float $retencion,
        float $retencionPercentage
    ): Document {
        // Buscar el servicio de factura administrativa en CATALOG
        $servicioAdmin = \App\Models\Catalog\Service::withoutGlobalScopes()
            ->where('tenant_id', $settlement->tenant_id)
            ->where('concept_type', 'administrative_fee')
            ->first();

        if (! $servicioAdmin) {
            throw new \RuntimeException('No existe un servicio de tipo "administrative_fee" en el catálogo.');
        }

        // Crear el borrador de factura administrativa
        $invoice = Document::create([
            'tenant_id' => $settlement->tenant_id,
            'document_type' => 'invoice',
            'status' => 'draft',
            'client_party_id' => $settlement->professional_party_id,
            'series' => 'A',
            'currency' => 'VES',
            'exchange_rate' => $this->getExchangeRate($settlement),
        ]);

        // Línea de la factura administrativa con IVA 16%
        $baseImponible = $retencion;
        $iva = round($baseImponible * 0.16, 2);
        $totalLinea = $baseImponible + $iva;

        DocumentLine::create([
            'tenant_id' => $settlement->tenant_id,
            'document_id' => $invoice->id,
            'line_type' => 'clinic_income',
            'service_id' => $servicioAdmin->id,
            'description' => 'Servicios administrativos de gestión de honorarios (' . $retencionPercentage . '%)',
            'quantity' => 1,
            'unit_price_usd' => round($baseImponible / $invoice->exchange_rate, 2),
            'unit_price_ves' => $baseImponible,
            'tax_rate' => 16,
            'tax_amount' => $iva,
            'line_total' => $totalLinea,
        ]);

        $invoice->update([
            'subtotal' => $baseImponible,
            'tax_total' => $iva,
            'total' => $totalLinea,
        ]);

        // Emitir la factura administrativa (usando IssueInvoiceAction, pero sin generar honorarios)
        // Nota: IssueInvoiceAction genera honorarios para líneas professional_fee.
        // Esta factura solo tiene líneas clinic_income, así que no genera honorarios.
        $action = app(\App\Actions\Billing\IssueInvoiceAction::class);
        $issued = $action->execute($invoice->fresh());

        return $issued;
    }

    private function getExchangeRate(Settlement $settlement): float
    {
        // Usar la tasa del último documento emitido del profesional en el período,
        // o la tasa actual si no hay.
        $lastFee = Fee::withoutGlobalScopes()
            ->where('tenant_id', $settlement->tenant_id)
            ->where('professional_party_id', $settlement->professional_party_id)
            ->latest()
            ->first();

        return $lastFee ? (float) $lastFee->exchange_rate : 550.0;
    }

    private function registerPayableToProfessional(
        Settlement $settlement,
        float $neto,
        Tenant $tenant
    ): void {
        // Crear la CxP al profesional
        $payable = \App\Models\Finance\Payable::create([
            'tenant_id' => $settlement->tenant_id,
            'destination_type' => 'professional',
            'destination_party_id' => $settlement->professional_party_id,
            'source_document_id' => null,
            'amount' => $neto,
            'paid_amount' => 0,
            'balance' => $neto,
            'status' => 'pending',
        ]);

        // Registrar el pago (con CashMovement de salida)
        app(\App\Actions\Finance\RegisterPayablePaymentAction::class)->execute(
            $payable,
            $neto,
            'transfer', // Forma de pago por defecto; en producción, se elige
            'VES',
            550, // Tasa por defecto; en producción, se usa la del día
            "Pago liquidación {$settlement->id}",
        );
    }
}
