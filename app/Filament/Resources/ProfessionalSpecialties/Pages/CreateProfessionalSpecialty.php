<?php

namespace App\Filament\Resources\ProfessionalSpecialties\Pages;

use App\Filament\Resources\ProfessionalSpecialties\ProfessionalSpecialtyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProfessionalSpecialty extends CreateRecord
{
    protected static string $resource = ProfessionalSpecialtyResource::class;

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
