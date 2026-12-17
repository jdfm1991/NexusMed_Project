<?php

namespace App\Services\Finance;

use App\Models\Billing\Document;
use App\Models\Finance\Receivable;
use App\Models\Parties\PartyRole;

final class CreateReceivableService
{
    /**
     * Crea una cuenta por cobrar a partir de una factura emitida.
     *
     * Determina el source_type según el rol del cliente fiscal en el tenant:
     * - insurer → 'insurer'
     * - company → 'company'
     * - patient (o sin rol) → 'patient'
     *
     * Cashea se determina al cobrar (no al emitir), porque depende del método de pago.
     */
    public function createFromDocument(Document $document): Receivable
    {
        // 1. Determinar el source_type según el rol del cliente en el tenant
        $sourceType = $this->determineSourceType($document);

        // 2. Crear la CxC
        return Receivable::create([
            'tenant_id' => $document->tenant_id,
            'source_type' => $sourceType,
            'source_party_id' => $document->client_party_id,
            'document_id' => $document->id,
            'original_amount' => $document->total,
            'paid_amount' => 0,
            'balance' => $document->total,
            'status' => 'pending',
            'due_date' => null, // Se asigna según el acuerdo con la aseguradora/empresa
        ]);
    }

    private function determineSourceType(Document $document): string
    {
        // Buscar el PartyRole del cliente en el tenant
        $partyRole = PartyRole::withoutGlobalScopes()
            ->where('party_id', $document->client_party_id)
            ->where('tenant_id', $document->tenant_id)
            ->where('is_active', true)
            ->whereIn('role', ['insurer', 'company', 'patient'])
            ->first();

        return match ($partyRole?->role) {
            'insurer' => 'insurer',
            'company' => 'company',
            default => 'patient',
        };
    }
}