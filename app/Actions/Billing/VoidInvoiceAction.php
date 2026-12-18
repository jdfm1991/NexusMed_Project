<?php

namespace App\Actions\Billing;

use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Finance\Receivable;
use Illuminate\Support\Facades\DB;

final class VoidInvoiceAction
{
    public function __construct(
        private readonly IssueNoteAction $issueNote,
    ) {}

    /**
     * Anula una factura emitida generando una Nota de Crédito.
     *
     * @param Document $invoice Factura en estado 'issued'
     * @param string $reason Motivo de anulación
     * @param bool $isTotal true = anulación total, false = anulación parcial
     * @param array $linesToAdjust Líneas a ajustar (solo para parcial): [['line_id' => ..., 'amount' => ...], ...]
     * @return Document La Nota de Crédito emitida
     * @throws \RuntimeException Si la validación falla
     */
    public function execute(Document $invoice, string $reason, bool $isTotal = true, array $linesToAdjust = []): Document
    {
        // 1. Validar que la factura esté emitida
        if (! $invoice->isInvoice() || ! $invoice->isIssued()) {
            throw new \RuntimeException('Solo se pueden anular facturas emitidas.');
        }

        // 2. Validar que no tenga ya una NC de anulación total
        $existingVoid = Document::where('related_document_id', $invoice->id)
            ->where('document_type', 'credit_note')
            ->where('status', 'issued')
            ->exists();

        if ($existingVoid && $isTotal) {
            throw new \RuntimeException('La factura ya tiene una Nota de Crédito de anulación total.');
        }

        return DB::transaction(function () use ($invoice, $reason, $isTotal, $linesToAdjust) {
            // 3. Crear el borrador de la NC
            $creditNote = $this->createCreditNoteDraft($invoice, $reason, $isTotal, $linesToAdjust);

            // 4. Emitir la NC (usa IssueNoteAction)
            $creditNote = $this->issueNote->execute($creditNote);

            // 5. Revertir o ajustar la CxC
            $this->adjustReceivable($invoice, $creditNote, $isTotal);

            // 6. Si es anulación total, marcar la factura como 'voided'
            if ($isTotal) {
                $invoice->update([
                    'status' => 'voided',
                    'void_reason' => $reason,
                ]);
            }

            \App\Services\Reporting\AuditService::logInvoiceVoided($invoice, $creditNote);

            // 7. Honorarios: NO se tocan (D-88, RN-PY-07)

            return $creditNote;
        });
    }

    private function createCreditNoteDraft(Document $invoice, string $reason, bool $isTotal, array $linesToAdjust): Document
    {
        $creditNote = Document::create([
            'tenant_id' => $invoice->tenant_id,
            'document_type' => 'credit_note',
            'status' => 'draft',
            'client_party_id' => $invoice->client_party_id,
            'series' => $invoice->series,
            'currency' => $invoice->currency,
            'exchange_rate' => $invoice->exchange_rate,
            'related_document_id' => $invoice->id,
            'void_reason' => $reason,
            'metadata' => [
                'is_total' => $isTotal,
                'original_total' => (float) $invoice->total,
            ],
        ]);

        // Copiar líneas (total) o crear líneas de ajuste (parcial)
        if ($isTotal) {
            foreach ($invoice->lines as $line) {
                DocumentLine::create([
                    'tenant_id' => $invoice->tenant_id,
                    'document_id' => $creditNote->id,
                    'line_type' => $line->line_type,
                    'service_id' => $line->service_id,
                    'product_id' => $line->product_id,
                    'professional_party_id' => $line->professional_party_id,
                    'description' => 'Anulación: ' . $line->description,
                    'quantity' => $line->quantity,
                    'unit_price_usd' => $line->unit_price_usd,
                    'unit_price_ves' => $line->unit_price_ves,
                    'tax_rate' => $line->tax_rate,
                    'tax_amount' => $line->tax_amount,
                    'line_total' => $line->line_total,
                ]);
            }

            $creditNote->update([
                'subtotal' => $invoice->subtotal,
                'tax_total' => $invoice->tax_total,
                'total' => $invoice->total,
            ]);
        } else {
            // Anulación parcial: crear una sola línea de ajuste por el monto total a acreditar
            $adjustmentTotal = collect($linesToAdjust)->sum('amount');

            DocumentLine::create([
                'tenant_id' => $invoice->tenant_id,
                'document_id' => $creditNote->id,
                'line_type' => 'clinic_income',
                'description' => 'Ajuste parcial: ' . $reason,
                'quantity' => 1,
                'unit_price_usd' => $adjustmentTotal,
                'unit_price_ves' => $adjustmentTotal * $invoice->exchange_rate,
                'tax_rate' => 0,
                'tax_amount' => 0,
                'line_total' => $adjustmentTotal * $invoice->exchange_rate,
            ]);

            $creditNote->update([
                'subtotal' => $adjustmentTotal * $invoice->exchange_rate,
                'tax_total' => 0,
                'total' => $adjustmentTotal * $invoice->exchange_rate,
            ]);
        }

        return $creditNote->fresh();
    }

    private function adjustReceivable(Document $invoice, Document $creditNote, bool $isTotal): void
    {
        $receivable = Receivable::where('document_id', $invoice->id)->first();

        if (! $receivable) {
            // Si no hay CxC (ej. pago al contado), no hay nada que ajustar
            return;
        }

        if ($isTotal) {
            // Anulación total: la CxC se marca como 'paid' (o 'cancelled' si existe el estado)
            $receivable->update([
                'balance' => 0,
                'status' => 'paid', // TODO: agregar estado 'cancelled' si se requiere
            ]);
        } else {
            // Anulación parcial: reducir el saldo
            $newBalance = max(0, $receivable->balance - $creditNote->total);

            $receivable->update([
                'balance' => $newBalance,
                'status' => $newBalance <= 0 ? 'paid' : 'partial',
            ]);
        }
    }
}
