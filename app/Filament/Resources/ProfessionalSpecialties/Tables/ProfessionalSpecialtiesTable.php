<?php

namespace App\Filament\Resources\ProfessionalSpecialties\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProfessionalSpecialtiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('partyRole.party.name')
                    ->label('Profesional')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('specialty.name')
                    ->label('Especialidad')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tenant.name')
                    ->label('Clínica')
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('specialty_id')
                    ->label('Especialidad')
                    ->relationship('specialty', 'name'),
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
