<?php

namespace App\Services\Billing;

use App\Models\Billing\PrintResponse;
use Illuminate\Support\Str;

final class MockPrinterService
{
    /**
     * Simula el envío a la imprenta digital.
     * Soporta escenarios: accepted, rejected, timeout, pending, slow.
     */
    public function send(array $payload): array
    {
        $documentId = $payload['document']['document_id'] ?? null;
        $idempotencyKey = $payload['idempotency_key'] ?? (string) Str::uuid();

        // 1. Verificar idempotencia (D-82)
        $existing = PrintResponse::where('idempotency_key', $idempotencyKey)
            ->where('status', 'success')
            ->first();

        if ($existing) {
            return $existing->response_payload;
        }

        // 2. Determinar escenario
        $scenario = $this->resolveScenario($documentId);

        // 3. Simular latencia si aplica
        $latency = config('mock_printer.latency_ms', 0);
        if ($latency > 0) {
            usleep($latency * 1000);
        }

        // 4. Registrar la solicitud (inmutable, RI-05)
        $printResponse = PrintResponse::create([
            'tenant_id' => $payload['tenant_id'],
            'document_id' => $documentId,
            'request_payload' => $payload,
            'status' => 'pending',
            'attempt' => 1,
            'idempotency_key' => $idempotencyKey,
        ]);

        // 5. Generar respuesta según escenario
        $response = $this->buildResponse($scenario, $documentId);

        // 6. Actualizar el registro con la respuesta
        $printResponse->update([
            'response_payload' => $response,
            'status' => $response['status'] === 'accepted' ? 'success' : 'error',
        ]);

        return $response;
    }

    private function resolveScenario(?string $documentId): string
    {
        $byDocument = config('mock_printer.scenario_by_document', []);

        if ($documentId && isset($byDocument[$documentId])) {
            return $byDocument[$documentId];
        }

        return config('mock_printer.default_scenario', 'accepted');
    }

    private function buildResponse(string $scenario, ?string $documentId): array
    {
        return match ($scenario) {
            'accepted' => [
                'status' => 'accepted',
                'control_number' => '00-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
                'document_number' => (string) random_int(1, 999999),
                'series' => 'A',
                'issued_at' => now()->toIso8601String(),
                'validation' => [
                    'structure_valid' => true,
                    'rif_valid' => true,
                    'errors' => [],
                ],
                'errors' => [],
            ],
            'rejected' => [
                'status' => 'rejected',
                'control_number' => null,
                'document_number' => null,
                'series' => null,
                'issued_at' => null,
                'validation' => [
                    'structure_valid' => false,
                    'rif_valid' => false,
                    'errors' => [
                        [
                            'code' => config('mock_printer.rejection_code', 'ERR_STRUCTURE_INVALID'),
                            'message' => 'El documento fue rechazado por el Mock (simulación).',
                            'field' => 'document',
                        ],
                    ],
                ],
                'errors' => [
                    [
                        'code' => config('mock_printer.rejection_code', 'ERR_STRUCTURE_INVALID'),
                        'message' => 'El documento fue rechazado por el Mock (simulación).',
                        'field' => 'document',
                    ],
                ],
            ],
            'timeout' => [
                'status' => 'timeout',
                'control_number' => null,
                'document_number' => null,
                'series' => null,
                'issued_at' => null,
                'validation' => [
                    'structure_valid' => false,
                    'rif_valid' => false,
                    'errors' => [
                        [
                            'code' => 'ERR_TIMEOUT',
                            'message' => 'El Mock no respondió en el tiempo esperado (simulación).',
                            'field' => null,
                        ],
                    ],
                ],
                'errors' => [
                    [
                        'code' => 'ERR_TIMEOUT',
                        'message' => 'El Mock no respondió en el tiempo esperado (simulación).',
                        'field' => null,
                    ],
                ],
            ],
            'pending' => [
                'status' => 'pending',
                'control_number' => null,
                'document_number' => null,
                'series' => null,
                'issued_at' => null,
                'validation' => [
                    'structure_valid' => true,
                    'rif_valid' => true,
                    'errors' => [],
                ],
                'errors' => [],
            ],
            'slow' => [
                'status' => 'accepted',
                'control_number' => '00-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
                'document_number' => (string) random_int(1, 999999),
                'series' => 'A',
                'issued_at' => now()->toIso8601String(),
                'validation' => [
                    'structure_valid' => true,
                    'rif_valid' => true,
                    'errors' => [],
                ],
                'errors' => [],
            ],
            default => [
                'status' => 'accepted',
                'control_number' => '00-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
                'document_number' => (string) random_int(1, 999999),
                'series' => 'A',
                'issued_at' => now()->toIso8601String(),
                'validation' => [
                    'structure_valid' => true,
                    'rif_valid' => true,
                    'errors' => [],
                ],
                'errors' => [],
            ],
        };
    }
}