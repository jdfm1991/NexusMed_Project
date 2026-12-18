<?php

namespace App\Filament\Resources\Reports\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('report_code')
                    ->label('Reporte')
                    ->badge(),
                TextColumn::make('parameters')
                    ->label('Parámetros')
                    ->formatStateUsing(fn($state) => json_encode($state))
                    ->limit(50),
                TextColumn::make('executor.name')
                    ->label('Ejecutado por')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
