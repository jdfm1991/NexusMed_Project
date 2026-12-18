<?php

namespace App\Filament\Resources\StockItems\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StockItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->label('Producto')
                    ->options(\App\Models\Catalog\Product::where('stock_tracked', true)->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                TextInput::make('current_stock')
                    ->label('Stock Actual')
                    ->numeric()
                    ->disabled()
                    ->default(0),
                TextInput::make('minimum_stock')
                    ->label('Stock Mínimo')
                    ->numeric()
                    ->required()
                    ->default(0),
            ]);
    }
}
