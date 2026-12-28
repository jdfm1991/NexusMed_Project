<?php

namespace App\Actions\Billing;

use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Billing\FiscalSnapshot;
use App\Models\Billing\NumberingSequence;
use App\Models\Catalog\Service;
use App\Models\Identity\Tenant;
use App\Models\Parties\Party;
use App\Services\Billing\MockPrinterService;
use App\Services\Payroll\GenerateFeesService;
use App\Services\Finance\CreateReceivableService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class IssueInvoiceAction
{
    public function __construct(
        private readonly MockPrinterService $printer,
        private readonly GenerateFeesService $fees,
        private readonly CreateReceivableService $receivables,
    ) {}

    /**
     * Emite una factura desde un borrador.
     *
     * @param Document $document Documento en estado 'draft' o 'ready'
     * @return Document Documento en estado 'issued'
     * @throws \RuntimeException Si la validación falla
     */
    public function execute(Document $document): Document
    {
        // 1. Validar que el documento esté en estado válido para emitir
        if (! in_array($document->status, ['draft', 'ready'])) {
            throw new \RuntimeException("El documento no está en estado emitible (actual: {$document->status}).");
        }

        // 2. Validar que tenga líneas
        if ($document->lines()->count() === 0) {
            throw new \RuntimeException('El documento no tiene líneas.');
        }

        // 3. Validar que tenga cliente fiscal
        if (! $document->client_party_id) {
            throw new \RuntimeException('El documento no tiene cliente fiscal.');
        }

        // 4. Validar que tenga tasa de cambio si hay montos en USD
        if ($document->exchange_rate <= 0) {
            throw new \RuntimeException('El documento no tiene tasa de cambio válida.');
        }

        
        if (! $document->exchange_rate || $document->exchange_rate <= 0) {
            $exchangeRate = app(\App\Services\Catalog\ExchangeRateService::class)->resolve(
                $document->currency === 'VES' ? 'USD' : $document->currency,
                now()->toDateString(),
            );
            $document->update(['exchange_rate' => $exchangeRate]);
        }

        return DB::transaction(function () use ($document) {
            // 5. Bloquear la secuencia de numeración (D-83)
            $sequence = NumberingSequence::withoutGlobalScopes()
                ->where('tenant_id', $document->tenant_id)
                ->where('document_type', $document->document_type)
                ->where('series', $document->series ?? 'A')
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                throw new \RuntimeException('No hay secuencia de numeración activa para este tipo y serie.');
            }

            // 6. Asignar número y número de control
            $number = $sequence->next();
            $controlNumber = ($sequence->control_prefix ?? '00-') . $number;

            // 7. Preparar payload para el Mock
            $payload = $this->buildPayload($document, $number, $controlNumber);

            // 8. Enviar al Mock (síncrono en MVP; en producción sería asíncrono vía cola)
            $response = $this->printer->send($payload);

            // 9. Procesar respuesta del Mock
            if ($response['status'] !== 'accepted') {
                // Si el Mock rechaza, el documento vuelve a 'ready' con el error registrado
                $document->update(['status' => 'ready']);
                throw new \RuntimeException('El Mock rechazó el documento: ' . ($response['errors'][0]['message'] ?? 'Error desconocido'));
            }

            // 10. Actualizar el documento a 'issued'
            $document->update([
                'status' => 'issued',
                'number' => $number,
                'control_number' => $controlNumber,
                'issue_date' => now(),
            ]);

            // 11. Crear snapshot fiscal (inmutable)
            $this->createFiscalSnapshot($document, $response);

            \App\Services\Reporting\AuditService::logInvoiceIssued($document);

            // 12. Generar honorarios (PAYROLL) desde las líneas de tipo 'professional_fee'
            $this->fees->generate($document);

            // 13. Crear cuenta por cobrar (FINANCE)
            $this->receivables->createFromDocument($document);

            return $document->fresh();
        });
    }

    private function buildPayload(Document $document, string $number, string $controlNumber): array
    {
        $tenant = Tenant::find($document->tenant_id);
        $client = Party::find($document->client_party_id);

        return [
            'idempotency_key' => (string) Str::uuid(),
            'tenant_id' => $document->tenant_id,
            'document' => [
                'document_id' => $document->id,
                'document_type' => $document->document_type,
                'issue_date' => now()->toIso8601String(),
                'currency' => $document->currency,
                'exchange_rate' => (float) $document->exchange_rate,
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
                'lines' => $document->lines->map(fn(DocumentLine $line) => [
                    'line_type' => $line->line_type,
                    'description' => $line->description,
                    'quantity' => (float) $line->quantity,
                    'unit_price_usd' => (float) $line->unit_price_usd,
                    'unit_price_ves' => (float) $line->unit_price_ves,
                    'tax_rate' => (float) $line->tax_rate,
                    'tax_amount' => (float) $line->tax_amount,
                    'line_total' => (float) $line->line_total,
                ])->toArray(),
                'subtotal' => (float) $document->subtotal,
                'tax_total' => (float) $document->tax_total,
                'total' => (float) $document->total,
                'related_document_id' => $document->related_document_id,
            ],
        ];
    }

    private function createFiscalSnapshot(Document $document, array $response): void
    {
        $tenant = Tenant::find($document->tenant_id);
        $client = Party::find($document->client_party_id);

        FiscalSnapshot::create([
            'tenant_id' => $document->tenant_id,
            'document_id' => $document->id,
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
            'exchange_rate' => $document->exchange_rate,
            'tax_data' => [
                'subtotal' => (float) $document->subtotal,
                'tax_total' => (float) $document->tax_total,
                'total' => (float) $document->total,
            ],
            'mock_response' => $response,
        ]);
    }
}
