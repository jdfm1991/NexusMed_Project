<?php

namespace App\Services\Payroll;

use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Catalog\DistributionRule;

final class GenerateFeesService
{
    /**
     * Genera los honorarios (CxP) a partir de las líneas de tipo 'professional_fee'.
     */
    public function generate(Document $document): void
    {
        $feeLines = $document->lines()->where('line_type', 'professional_fee')->get();

        foreach ($feeLines as $line) {
            // Cada línea de honorario ya tiene el monto y el profesional asignado
            // (la distribución se hizo al crear el borrador desde CATALOG)
            // Aquí solo se registra la obligación en payroll.fees

            \App\Models\Payroll\Fee::create([
                'tenant_id' => $document->tenant_id,
                'document_id' => $document->id,
                'document_line_id' => $line->id,
                'professional_party_id' => $line->professional_party_id,
                'component_type' => 'specialist', // TODO: viene de la distribución
                'percentage' => 0, // TODO: viene de la distribución
                'amount_ves' => $line->line_total,
                'amount_usd' => $line->unit_price_usd * $line->quantity,
                'exchange_rate' => $document->exchange_rate,
                'status' => 'pending',
            ]);
        }
    }
}