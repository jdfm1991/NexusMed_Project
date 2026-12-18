<?php

namespace App\Services\Payroll;

use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Payroll\Fee;

final class GenerateFeesService
{
    /**
     * Genera los honorarios (CxP) a partir de las líneas de tipo 'professional_fee'.
     *
     * Cada línea de honorario debe tener:
     * - professional_party_id (el profesional seleccionado al facturar)
     * - distribution_rule_id (la regla que originó esta línea)
     * - line_total (el monto en VES)
     */
    public function generate(Document $document): void
    {
        $feeLines = $document->lines()
            ->where('line_type', 'professional_fee')
            ->get();

        foreach ($feeLines as $line) {
            // Validar que tenga los datos necesarios
            if (! $line->professional_party_id) {
                throw new \RuntimeException("La línea {$line->id} no tiene profesional asignado.");
            }

            if (! $line->distribution_rule_id) {
                throw new \RuntimeException("La línea {$line->id} no tiene regla de distribución asignada.");
            }

            // Leer la regla de distribución
            $rule = \App\Models\Catalog\DistributionRule::withoutGlobalScopes()
                ->find($line->distribution_rule_id);

            if (! $rule) {
                throw new \RuntimeException("La regla de distribución {$line->distribution_rule_id} no existe.");
            }

            // Crear el honorario
            $fee = Fee::create([
                'tenant_id' => $document->tenant_id,
                'document_id' => $document->id,
                'document_line_id' => $line->id,
                'professional_party_id' => $line->professional_party_id,
                'component_type' => $rule->component_type,
                'percentage' => $rule->percentage,
                'amount_ves' => $line->line_total,
                'amount_usd' => $line->unit_price_usd * $line->quantity,
                'exchange_rate' => $document->exchange_rate,
                'status' => 'pending',
            ]);

            \App\Services\Reporting\AuditService::logFeeGenerated($fee);
        }
    }
}
