<?php

namespace App\Filament\Resources\Admissions\Pages;

use App\Filament\Resources\Admissions\AdmissionResource;
use App\Models\Clinical\Admission;
use Filament\Resources\Pages\CreateRecord;

class CreateAdmission extends CreateRecord
{
    protected static string $resource = AdmissionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = session('current_tenant_id');
        $data['created_by'] = auth()->id();
        $data['status'] = 'open';

        // Generar número de ingreso secuencial por tenant
        $lastAdmission = Admission::withoutGlobalScopes()
            ->where('tenant_id', $data['tenant_id'])
            ->orderBy('admission_number', 'desc')
            ->first();

        $nextNumber = $lastAdmission
            ? ((int) $lastAdmission->admission_number) + 1
            : 1;

        $data['admission_number'] = str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()->label('Crear'),
            $this->getCancelFormAction()->label('Cancelar'),
        ];
    }
}
