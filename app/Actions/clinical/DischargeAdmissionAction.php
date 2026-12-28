<?php

namespace App\Actions\Clinical;

use App\Models\Clinical\Admission;

final class DischargeAdmissionAction
{
    public function execute(Admission $admission): Admission
    {
        if (! $admission->isOpen()) {
            throw new \RuntimeException('Solo se pueden dar de alta ingresos abiertos.');
        }

        $admission->update([
            'status' => 'discharged',
            'discharge_date' => now(),
            'discharged_by' => auth()->id(),
        ]);

        return $admission->fresh();
    }
}