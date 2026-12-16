<?php

namespace App\Filament\Resources\Fees\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('professional.name')
                    ->label('Profesional')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('document.control_number')
                    ->label('Factura')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('component_type')
                    ->label('Componente')
                    ->badge(),
                TextColumn::make('percentage')
                    ->label('%')
                    ->suffix('%'),
                TextColumn::make('amount_ves')
                    ->label('Monto VES')
                    ->money('VES')
                    ->sortable(),
                TextColumn::make('amount_usd')
                    ->label('Monto USD')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'pending' => 'Pendiente',
                        'settled' => 'Liquidado',
                        'paid' => 'Pagado',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'pending' => 'warning',
                        'settled' => 'info',
                        'paid' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'pending' => 'Pendiente',
                        'settled' => 'Liquidado',
                        'paid' => 'Pagado',
                    ]),
                SelectFilter::make('professional_party_id')
                    ->label('Profesional')
                    ->relationship('professional', 'name'),
            ])
            ->actions([
                EditAction::make(),
            ]);
    }
}
