<?php

namespace App\Jobs;

use App\Models\Billing\Document;
use App\Services\Billing\MockPrinterService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ReconcileFiscalDocuments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(MockPrinterService $printer): void
    {
        // 1. Documentos en 'sent' que llevan más del umbral sin respuesta
        // Traer TODOS los documentos en 'sent' (sin filtrar por umbral en SQL)
        $sentDocs = Document::withoutGlobalScopes()
            ->where('status', 'sent')
            ->get();

        foreach ($sentDocs as $doc) {
            // Leer el umbral específico del tenant del documento
            $threshold = $this->getThresholdMinutes($doc->tenant_id);

            if ($doc->updated_at < now()->subMinutes($threshold)) {
                $doc->update(['status' => 'contingency']);
                Log::warning("Documento {$doc->id} pasado a contingencia por umbral de {$threshold} minutos.");
            }
        }

        // 2. Documentos en 'contingency' que pueden regularizarse
        $contingencyDocs = Document::withoutGlobalScopes()
            ->where('status', 'contingency')
            ->get();

        foreach ($contingencyDocs as $doc) {
            try {
                // Reintentar envío al Mock
                $payload = $this->buildPayload($doc);
                $response = $printer->send($payload);

                if ($response['status'] === 'accepted') {
                    $doc->update([
                        'status' => 'issued',
                        'number' => $response['document_number'],
                        'control_number' => $response['control_number'],
                        'issue_date' => now(),
                    ]);
                    Log::info("Documento {$doc->id} regularizado y emitido.");
                }
            } catch (\Throwable $e) {
                Log::error("Error al regularizar documento {$doc->id}: {$e->getMessage()}");
            }
        }
    }

    private function buildPayload(Document $document): array
    {
        $tenant = \App\Models\Identity\Tenant::find($document->tenant_id);
        $client = \App\Models\Parties\Party::find($document->client_party_id);

        return [
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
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
                'lines' => $document->lines->map(fn($line) => [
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
            ],
        ];
    }

    private function getThresholdMinutes(string $tenantId): int
    {
        $tenant = \App\Models\Identity\Tenant::find($tenantId);
        $threshold = $tenant->settings['sent_to_contingency_minutes'] ?? null;

        return $threshold !== null
            ? (int) $threshold
            : config('billing.sent_to_contingency_minutes', 60);
    }
}
