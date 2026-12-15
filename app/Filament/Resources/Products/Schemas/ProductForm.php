<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Catalog\Category;
use App\Models\Catalog\Unit;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Código')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Descripción')
                    ->columnSpanFull(),
                Select::make('category_id')
                    ->label('Categoría')
                    ->options(Category::pluck('name', 'id'))
                    ->searchable()
                    ->nullable(),
                Select::make('unit_id')
                    ->label('Unidad de Medida')
                    ->options(Unit::pluck('name', 'id'))
                    ->searchable()
                    ->nullable(),
                TextInput::make('price_usd')
                    ->label('Precio (USD)')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->prefix('$'),
                Select::make('tax_classification')
                    ->label('Clasificación Fiscal')
                    ->options([
                        'exempt' => 'Exento',
                        'taxed' => 'Gravado',
                        'exonerated' => 'Exonerado',
                    ])
                    ->required()
                    ->default('exempt'),
                Toggle::make('stock_tracked')
                    ->label('Controlar inventario')
                    ->helperText('Activa esta opción si el producto debe llevar control de existencias.')
                    ->default(true),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),
            ]);
    }
}
