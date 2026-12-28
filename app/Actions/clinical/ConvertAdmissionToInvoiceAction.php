<?php

namespace App\Actions\Clinical;

use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Clinical\Admission;
use Illuminate\Support\Facades\DB;

final class ConvertAdmissionToInvoiceAction
{
    public function execute(Admission $admission): Document
    {
        if (! $admission->isDischarged()) {
            throw new \RuntimeException('Solo se pueden convertir en factura ingresos dados de alta.');
        }

        if ($admission->charges()->count() === 0) {
            throw new \RuntimeException('El ingreso no tiene cargos para facturar.');
        }

        return DB::transaction(function () use ($admission) {
            // Crear el borrador de factura
            $document = Document::create([
                'tenant_id' => $admission->tenant_id,
                'document_type' => 'invoice',
                'status' => 'draft',
                'client_party_id' => $admission->patient_party_id,
                'patient_party_id' => $admission->patient_party_id,
                'admission_number' => $admission->admission_number,
                'series' => 'A',
                'currency' => 'VES',
                'exchange_rate' => app(\App\Services\Catalog\ExchangeRateService::class)->resolve('USD'),
            ]);

            // Copiar los cargos como líneas de la factura
            $subtotal = 0;
            $taxTotal = 0;

            foreach ($admission->charges as $charge) {
                DocumentLine::create([
                    'tenant_id' => $admission->tenant_id,
                    'document_id' => $document->id,
                    'line_type' => $charge->charge_type === 'professional_fee' ? 'professional_fee' : 'clinic_income',
                    'service_id' => $charge->service_id,
                    'product_id' => $charge->product_id,
                    'professional_party_id' => $charge->professional_party_id,
                    'distribution_rule_id' => $charge->distribution_rule_id,
                    'description' => $charge->description,
                    'quantity' => $charge->quantity,
                    'unit_price_usd' => $charge->unit_price_usd,
                    'unit_price_ves' => $charge->unit_price_ves,
                    'tax_rate' => $charge->tax_rate,
                    'tax_amount' => $charge->tax_amount,
                    'line_total' => $charge->line_total,
                ]);

                $subtotal += $charge->unit_price_ves * $charge->quantity;
                $taxTotal += $charge->tax_amount;
            }

            $document->update([
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'total' => $subtotal + $taxTotal,
            ]);

            // Cambiar el estado del ingreso a 'invoiced'
            $admission->update(['status' => 'invoiced']);

            return $document->fresh();
        });
    }
}
