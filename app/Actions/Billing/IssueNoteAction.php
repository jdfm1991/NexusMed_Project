<?php

namespace App\Actions\Billing;

use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Billing\FiscalSnapshot;
use App\Models\Billing\NumberingSequence;
use App\Models\Identity\Tenant;
use App\Models\Parties\Party;
use App\Services\Billing\MockPrinterService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class IssueNoteAction
{
    public function __construct(
        private readonly MockPrinterService $printer,
    ) {}

    /**
     * Emite una Nota de Crédito o Nota de Débito desde un borrador.
     *
     * @param Document $note Documento en estado 'draft' o 'ready' con document_type = 'credit_note' | 'debit_note'
     * @return Document Documento en estado 'issued'
     * @throws \RuntimeException Si la validación falla
     */
    public function execute(Document $note): Document
    {
        // 1. Validar tipo de documento
        if (! in_array($note->document_type, ['credit_note', 'debit_note'])) {
            throw new \RuntimeException("El documento no es una NC ni una ND (tipo: {$note->document_type}).");
        }

        // 2. Validar que tenga documento relacionado (factura original)
        if (! $note->related_document_id) {
            throw new \RuntimeException('La nota debe tener un documento relacionado (factura original).');
        }

        // 3. Validar que la factura original esté emitida
        $original = Document::find($note->related_document_id);
        if (! $original || $original->status !== 'issued') {
            throw new \RuntimeException('La factura original debe estar emitida para emitir una nota.');
        }

        // 4. Validar que tenga líneas
        if ($note->lines()->count() === 0) {
            throw new \RuntimeException('La nota no tiene líneas.');
        }

        // 5. Validar estado emitible
        if (! in_array($note->status, ['draft', 'ready'])) {
            throw new \RuntimeException("La nota no está en estado emitible (actual: {$note->status}).");
        }

        return DB::transaction(function () use ($note, $original) {
            // 6. Bloquear secuencia de numeración (D-83)
            $sequence = NumberingSequence::withoutGlobalScopes()
                ->where('tenant_id', $note->tenant_id)
                ->where('document_type', $note->document_type)
                ->where('series', $note->series ?? 'A')
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                throw new \RuntimeException('No hay secuencia de numeración activa para este tipo y serie.');
            }

            // 7. Asignar número y número de control
            $number = $sequence->next();
            $controlNumber = ($sequence->control_prefix ?? '00-') . $number;

            // 8. Preparar payload y enviar al Mock
            $payload = $this->buildPayload($note, $original, $number, $controlNumber);
            $response = $this->printer->send($payload);

            // 9. Procesar respuesta
            if ($response['status'] !== 'accepted') {
                $note->update(['status' => 'ready']);
                throw new \RuntimeException('El Mock rechazó la nota: ' . ($response['errors'][0]['message'] ?? 'Error desconocido'));
            }

            // 10. Actualizar la nota a 'issued'
            $note->update([
                'status' => 'issued',
                'number' => $number,
                'control_number' => $controlNumber,
                'issue_date' => now(),
            ]);

            // 11. Crear snapshot fiscal
            $this->createFiscalSnapshot($note, $response);

            \App\Services\Reporting\AuditService::logInvoiceIssued($note);

            return $note->fresh();
        });
    }

    private function buildPayload(Document $note, Document $original, string $number, string $controlNumber): array
    {
        $tenant = Tenant::find($note->tenant_id);
        $client = Party::find($note->client_party_id);

        return [
            'idempotency_key' => (string) Str::uuid(),
            'tenant_id' => $note->tenant_id,
            'document' => [
                'document_id' => $note->id,
                'document_type' => $note->document_type,
                'issue_date' => now()->toIso8601String(),
                'currency' => $note->currency,
                'exchange_rate' => (float) $note->exchange_rate,
                'issuer' => [
                    'rif' => $tenant->rif,
                    'name' => $tenant->name,
                    'address' => $tenant->address,
                ],
                'client' => [
                    'rif' => $client->tax_id,
                    'name' => $client->name,
                    'address' => $client->address,
                ],
                'lines' => $note->lines->map(fn (DocumentLine $line) => [
                    'line_type' => $line->line_type,
                    'description' => $line->description,
                    'quantity' => (float) $line->quantity,
                    'unit_price_usd' => (float) $line->unit_price_usd,
                    'unit_price_ves' => (float) $line->unit_price_ves,
                    'tax_rate' => (float) $line->tax_rate,
                    'tax_amount' => (float) $line->tax_amount,
                    'line_total' => (float) $line->line_total,
                ])->toArray(),
                'subtotal' => (float) $note->subtotal,
                'tax_total' => (float) $note->tax_total,
                'total' => (float) $note->total,
                'related_document_id' => $note->related_document_id,
                'related_control_number' => $original->control_number,
            ],
        ];
    }

    private function createFiscalSnapshot(Document $note, array $response): void
    {
        $tenant = Tenant::find($note->tenant_id);
        $client = Party::find($note->client_party_id);

        FiscalSnapshot::create([
            'tenant_id' => $note->tenant_id,
            'document_id' => $note->id,
            'issuer_data' => [
                'rif' => $tenant->rif,
                'name' => $tenant->name,
                'address' => $tenant->address,
            ],
            'client_data' => [
                'rif' => $client->tax_id,
                'name' => $client->name,
                'address' => $client->address,
            ],
            'exchange_rate' => $note->exchange_rate,
            'tax_data' => [
                'subtotal' => (float) $note->subtotal,
                'tax_total' => (float) $note->tax_total,
                'total' => (float) $note->total,
            ],
            'mock_response' => $response,
        ]);
    }
}