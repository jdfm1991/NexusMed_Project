<?php

namespace App\Filament\Resources\Units\Pages;

use App\Filament\Resources\Units\UnitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUnit extends CreateRecord
{
    protected static string $resource = UnitResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = session('current_tenant_id');

        return $data;
    }

    public function mount(): void
    {
        if (! session('current_tenant_id')) {
            $this->redirect(\App\Filament\Pages\SelectTenant::getUrl());
        }

        parent::mount();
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
