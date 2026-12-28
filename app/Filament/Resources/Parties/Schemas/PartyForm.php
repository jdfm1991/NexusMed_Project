<?php

namespace App\Filament\Resources\Parties\Schemas;

use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PartyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label('Tipo')
                    ->options([
                        'person' => 'Persona Natural',
                        'organization' => 'Persona Jurídica',
                    ])
                    ->required()
                    ->live(),
                TextInput::make('name')
                    ->label('Nombre / Razón Social')
                    ->required()
                    ->maxLength(255),
                Select::make('tax_id_type')
                    ->label('Tipo de Identificación')
                    ->options([
                        'rif' => 'RIF',
                        'cedula' => 'Cédula',
                        'passport' => 'Pasaporte',
                        'none' => 'Sin identificación',
                    ])
                    ->nullable(),
                TextInput::make('tax_id')
                    ->label('Número de Identificación')
                    ->maxLength(20)
                    ->nullable()
                    ->unique(ignoreRecord: true),
                DatePicker::make('birth_date')
                    ->label('Fecha de Nacimiento')
                    ->nullable()
                    ->maxDate(now()),
                Select::make('sex')
                    ->label('Sexo')
                    ->options([
                        'male' => 'Masculino',
                        'female' => 'Femenino',
                        'other' => 'Otro',
                    ])
                    ->nullable(),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Teléfono')
                    ->maxLength(50),
                Textarea::make('address')
                    ->label('Dirección')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),
            ]);
    }
}
