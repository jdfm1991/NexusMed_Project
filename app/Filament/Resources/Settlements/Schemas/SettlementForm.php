<?php

namespace App\Filament\Resources\Settlements\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SettlementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('professional.name')
                    ->label('Profesional')
                    ->disabled(),
                DatePicker::make('period_start')
                    ->label('Inicio del Período')
                    ->disabled(),
                DatePicker::make('period_end')
                    ->label('Fin del Período')
                    ->disabled(),
                TextInput::make('total_amount')
                    ->label('Total')
                    ->disabled(),
                TextInput::make('status')
                    ->label('Estado')
                    ->disabled(),
            ]);
    }
}
