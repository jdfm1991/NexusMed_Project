<?php

namespace App\Filament\Resources\Payables\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PayableForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('destination_type')
                    ->label('Destino')
                    ->options([
                        'professional' => 'Profesional',
                        'supplier' => 'Proveedor',
                        'cashea' => 'Cashea',
                        'other' => 'Otro',
                    ])
                    ->required(),
                Select::make('destination_party_id')
                    ->label('Beneficiario')
                    ->options(\App\Models\Parties\Party::pluck('name', 'id'))
                    ->searchable()
                    ->nullable(),
                TextInput::make('amount')
                    ->label('Monto')
                    ->numeric()
                    ->required(),
                TextInput::make('paid_amount')
                    ->label('Monto Pagado')
                    ->numeric()
                    ->default(0),
                TextInput::make('balance')
                    ->label('Saldo')
                    ->numeric()
                    ->required(),
                Select::make('status')
                    ->label('Estado')
                    ->options([
                        'pending' => 'Pendiente',
                        'partial' => 'Parcial',
                        'paid' => 'Pagada',
                    ])
                    ->required()
                    ->default('pending'),
            ]);
    }
}
