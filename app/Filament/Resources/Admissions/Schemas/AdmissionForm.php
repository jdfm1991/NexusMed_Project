<?php

namespace App\Filament\Resources\Admissions\Schemas;

use App\Models\Parties\Party;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class AdmissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('patient_party_id')
                    ->label('Paciente')
                    ->options(
                        Party::whereHas('partyRoles', function ($query) {
                            $query->where('role', 'patient');
                        })->pluck('name', 'id')
                    )
                    ->searchable()
                    ->required()
                    ->disabled(fn(string $operation): bool => $operation === 'edit'),
                Select::make('type')
                    ->label('Tipo de Ingreso')
                    ->options([
                        'ambulatory' => 'Ambulatorio',
                        'hospitalization' => 'Hospitalización',
                        'emergency' => 'Emergencia',
                    ])
                    ->required()
                    ->default('ambulatory')
                    ->disabled(fn(string $operation): bool => $operation === 'edit'),
                DateTimePicker::make('admission_date')
                    ->label('Fecha de Ingreso')
                    ->required()
                    ->default(now())
                    ->disabled(fn(string $operation): bool => $operation === 'edit'),
                Select::make('treating_professional_party_id')
                    ->label('Médico Tratante')
                    ->options(
                        Party::whereHas('partyRoles', function ($query) {
                            $query->where('role', 'professional');
                        })->pluck('name', 'id')
                    )
                    ->searchable()
                    ->nullable(),
                Textarea::make('notes')
                    ->label('Notas')
                    ->columnSpanFull(),
            ]);
    }
}
