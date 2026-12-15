<?php

namespace App\Filament\Resources\ProfessionalSpecialties\Schemas;

use App\Models\Identity\Tenant;
use App\Models\Parties\PartyRole;
use App\Models\Parties\Specialty;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class ProfessionalSpecialtyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('party_role_id')
                    ->label('Profesional')
                    ->options(
                        PartyRole::where('role', 'professional')
                            ->with('party')
                            ->get()
                            ->pluck('party.name', 'id')
                    )
                    ->searchable()
                    ->required(),
                Select::make('specialty_id')
                    ->label('Especialidad')
                    ->options(Specialty::where('is_active', true)->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Select::make('tenant_id')
                    ->label('Clínica')
                    ->options(Tenant::where('is_active', true)->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
            ]);
    }
}
