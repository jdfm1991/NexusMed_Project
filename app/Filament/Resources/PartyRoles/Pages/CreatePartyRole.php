<?php

namespace App\Filament\Resources\PartyRoles\Pages;

use App\Filament\Resources\PartyRoles\PartyRoleResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePartyRole extends CreateRecord
{
    protected static string $resource = PartyRoleResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()
                ->label('Crear'),

            $this->getCancelFormAction()
                ->label('Cancelar'),
        ];
    }
}
