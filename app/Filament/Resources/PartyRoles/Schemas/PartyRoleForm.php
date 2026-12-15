<?php

namespace App\Filament\Resources\PartyRoles\Schemas;

use App\Models\Identity\Tenant;
use App\Models\Parties\Party;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PartyRoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('party_id')
                    ->label('Persona / Organización')
                    ->options(Party::pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Select::make('role')
                    ->label('Rol')
                    ->options([
                        'patient' => 'Paciente',
                        'fiscal_client' => 'Cliente Fiscal',
                        'insurer' => 'Aseguradora',
                        'company' => 'Empresa Convenio',
                        'professional' => 'Profesional',
                        'supplier' => 'Proveedor',
                    ])
                    ->required(),
                Select::make('tenant_id')
                    ->label('Clínica')
                    ->options(Tenant::where('is_active', true)->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),
            ]);
    }
}
