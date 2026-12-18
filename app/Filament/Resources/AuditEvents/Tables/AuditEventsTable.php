<?php

namespace App\Filament\Resources\AuditEvents\Tables;

use App\Models\Reporting\AuditEvent;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('action')
                    ->label('Acción')
                    ->badge()
                    ->searchable(),
                TextColumn::make('entity_type')
                    ->label('Entidad')
                    ->searchable(),
                TextColumn::make('entity_id')
                    ->label('ID Entidad')
                    ->limit(12)
                    ->tooltip(fn($record) => $record->entity_id)
                    ->searchable(),
                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->searchable()
                    ->placeholder('Sistema'),
                TextColumn::make('tenant.name')
                    ->label('Clínica')
                    ->searchable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Acción')
                    ->options(
                        fn() => AuditEvent::withoutGlobalScopes()
                            ->distinct()
                            ->pluck('action', 'action')
                            ->toArray()
                    ),
                SelectFilter::make('entity_type')
                    ->label('Entidad')
                    ->options(
                        fn() => AuditEvent::withoutGlobalScopes()
                            ->distinct()
                            ->pluck('entity_type', 'entity_type')
                            ->toArray()
                    ),
                Filter::make('created_at')
                    ->label('Fecha')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from')->label('Desde'),
                        \Filament\Forms\Components\DatePicker::make('until')->label('Hasta'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'], fn($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
