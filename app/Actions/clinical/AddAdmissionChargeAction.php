<?php

namespace App\Actions\Clinical;

use App\Models\Clinical\Admission;
use App\Models\Clinical\AdmissionCharge;

final class AddAdmissionChargeAction
{
    public function execute(Admission $admission, array $data): AdmissionCharge
    {
        if (! $admission->isOpen()) {
            throw new \RuntimeException('Solo se pueden agregar cargos a ingresos abiertos.');
        }

        return AdmissionCharge::create([
            'tenant_id' => $admission->tenant_id,
            'admission_id' => $admission->id,
            'charge_type' => $data['charge_type'],
            'service_id' => $data['service_id'] ?? null,
            'product_id' => $data['product_id'] ?? null,
            'professional_party_id' => $data['professional_party_id'] ?? null,
            'distribution_rule_id' => $data['distribution_rule_id'] ?? null,
            'description' => $data['description'],
            'quantity' => $data['quantity'],
            'unit_price_usd' => $data['unit_price_usd'],
            'unit_price_ves' => $data['unit_price_ves'],
            'tax_rate' => $data['tax_rate'] ?? 0,
            'tax_amount' => $data['tax_amount'] ?? 0,
            'line_total' => $data['line_total'],
        ]);
    }
}