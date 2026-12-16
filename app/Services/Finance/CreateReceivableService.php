<?php

namespace App\Services\Finance;

use App\Models\Billing\Document;
use App\Models\Finance\Receivable;

final class CreateReceivableService
{
    /**
     * Crea una cuenta por cobrar a partir de una factura emitida.
     */
    public function createFromDocument(Document $document): Receivable
    {
        return Receivable::create([
            'tenant_id' => $document->tenant_id,
            'source_type' => 'patient', // TODO: determinar según el cliente (paciente, aseguradora, empresa)
            'source_party_id' => $document->client_party_id,
            'document_id' => $document->id,
            'original_amount' => $document->total,
            'paid_amount' => 0,
            'balance' => $document->total,
            'status' => 'pending',
        ]);
    }
}