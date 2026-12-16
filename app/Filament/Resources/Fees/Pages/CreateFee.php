<?php

namespace App\Filament\Resources\Fees\Pages;

use App\Filament\Resources\Fees\FeeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFee extends CreateRecord
{
    protected static string $resource = FeeResource::class;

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
