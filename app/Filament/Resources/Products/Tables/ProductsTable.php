<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Categoría')
                    ->placeholder('—'),
                TextColumn::make('price_usd')
                    ->label('Precio USD')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('tax_classification')
                    ->label('Fiscal')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'exempt' => 'Exento',
                        'taxed' => 'Gravado',
                        'exonerated' => 'Exonerado',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'exempt' => 'success',
                        'taxed' => 'warning',
                        'exonerated' => 'info',
                        default => 'gray',
                    }),
                IconColumn::make('stock_tracked')
                    ->label('Inventario')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Activo'),
                SelectFilter::make('tax_classification')
                    ->label('Clasificación Fiscal')
                    ->options([
                        'exempt' => 'Exento',
                        'taxed' => 'Gravado',
                        'exonerated' => 'Exonerado',
                    ]),
                SelectFilter::make('stock_tracked')
                    ->label('Tipo de Concepto')
                    ->options([
                        'medical_service' => 'Servicio Médico',
                        'administrative_fee' => 'Concepto Administrativo',
                        'lease' => 'Arrendamiento',
                    ]),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
