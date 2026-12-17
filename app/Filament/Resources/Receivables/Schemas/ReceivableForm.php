<?php

namespace App\Filament\Resources\Receivables\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ReceivableForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('source_type')
                    ->label('Fuente')
                    ->options([
                        'patient' => 'Paciente',
                        'insurer' => 'Aseguradora',
                        'cashea' => 'Cashea',
                        'company' => 'Empresa',
                    ])
                    ->required(),
                Select::make('source_party_id')
                    ->label('Cliente')
                    ->options(\App\Models\Parties\Party::pluck('name', 'id'))
                    ->searchable()
                    ->nullable(),
                TextInput::make('original_amount')
                    ->label('Monto Original')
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
                        'negotiation' => 'En Negociación',
                        'uncollectible' => 'Incobrable',
                    ])
                    ->required()
                    ->default('pending'),
                DatePicker::make('due_date')
                    ->label('Fecha de Vencimiento')
                    ->nullable(),
            ]);
    }
}
