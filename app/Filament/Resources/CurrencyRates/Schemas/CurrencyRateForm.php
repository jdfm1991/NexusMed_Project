<?php

namespace App\Filament\Resources\CurrencyRates\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CurrencyRateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('currency_code')
                    ->label('Moneda')
                    ->options([
                        'USD' => 'Dólar (USD)',
                        'EUR' => 'Euro (EUR)',
                    ])
                    ->default('USD')
                    ->required(),
                TextInput::make('rate')
                    ->label('Tasa (Bs)')
                    ->numeric()
                    ->required()
                    ->step('0.0001')
                    ->minValue(0.0001)
                    ->helperText('Ingresa la tasa en bolívares por unidad de moneda.'),
                DatePicker::make('value_date')
                    ->label('Fecha Valor')
                    ->required()
                    ->default(now())
                    ->maxDate(now()),
                Select::make('source')
                    ->label('Fuente')
                    ->options([
                        'manual' => 'Manual',
                        'bcv' => 'BCV',
                    ])
                    ->default('manual')
                    ->required()
                    ->helperText('Si es manual, se registra con el usuario actual. Si es BCV, se asume que ya fue scrapeada.'),
                Toggle::make('is_active')
                    ->label('Activa')
                    ->default(true),
            ]);
    }
}
