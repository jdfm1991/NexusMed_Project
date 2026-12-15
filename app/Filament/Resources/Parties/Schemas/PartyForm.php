<?php

namespace App\Filament\Resources\Parties\Schemas;

use Filament\Forms;
use Filament\Schemas\Schema;

class PartyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\Select::make('type')
                    ->label('Tipo')
                    ->options([
                        'person' => 'Persona Natural',
                        'organization' => 'Persona Jurídica',
                    ])
                    ->required()
                    ->live(),
                Forms\Components\TextInput::make('name')
                    ->label('Nombre / Razón Social')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('tax_id_type')
                    ->label('Tipo de Identificación')
                    ->options([
                        'rif' => 'RIF',
                        'cedula' => 'Cédula',
                        'passport' => 'Pasaporte',
                        'none' => 'Sin identificación',
                    ])
                    ->nullable(),
                Forms\Components\TextInput::make('tax_id')
                    ->label('Número de Identificación')
                    ->maxLength(20)
                    ->nullable()
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255),
                Forms\Components\TextInput::make('phone')
                    ->label('Teléfono')
                    ->maxLength(50),
                Forms\Components\Textarea::make('address')
                    ->label('Dirección')
                    ->columnSpanFull(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),
            ]);
    }
}