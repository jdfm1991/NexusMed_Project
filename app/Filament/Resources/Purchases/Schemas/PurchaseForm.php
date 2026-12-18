<?php

namespace App\Filament\Resources\Purchases\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PurchaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('supplier_party_id')
                    ->label('Proveedor')
                    ->options(
                        \App\Models\Parties\Party::whereHas('partyRoles', function ($query) {
                            $query->where('role', 'supplier');
                        })->pluck('name', 'id')
                    )
                    ->searchable()
                    ->required(),
                DatePicker::make('purchase_date')
                    ->label('Fecha de Compra')
                    ->required()
                    ->default(now()),
                Select::make('currency')
                    ->label('Moneda')
                    ->options(['VES' => 'Bolívares', 'USD' => 'Dólares'])
                    ->default('VES')
                    ->required(),
                Repeater::make('items')
                    ->label('Ítems de la Compra')
                    ->relationship()
                    ->schema([
                        Select::make('product_id')
                            ->label('Producto')
                            ->options(\App\Models\Catalog\Product::pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        TextInput::make('quantity')
                            ->label('Cantidad')
                            ->numeric()
                            ->required()
                            ->minValue(0.01),
                        TextInput::make('unit_cost')
                            ->label('Costo Unitario')
                            ->numeric()
                            ->required()
                            ->minValue(0),
                    ])
                    ->columns(3)
                    ->defaultItems(0)
                    ->addActionLabel('Agregar Ítem')
                    ->columnSpanFull()
                    ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                        $data['tenant_id'] = session('current_tenant_id');
                        return $data;
                    }),
                TextInput::make('total')
                    ->label('Total')
                    ->numeric()
                    ->disabled()
                    ->default(0),
            ]);
    }
}
