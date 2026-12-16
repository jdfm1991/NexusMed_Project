<?php

namespace App\Filament\Resources\Fees\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('professional.name')
                    ->label('Profesional')
                    ->disabled(),
                TextInput::make('component_type')
                    ->label('Tipo de Componente')
                    ->disabled(),
                TextInput::make('percentage')
                    ->label('Porcentaje')
                    ->disabled(),
                TextInput::make('amount_ves')
                    ->label('Monto VES')
                    ->disabled(),
                TextInput::make('amount_usd')
                    ->label('Monto USD')
                    ->disabled(),
                TextInput::make('status')
                    ->label('Estado')
                    ->disabled(),
            ]);
    }
}
