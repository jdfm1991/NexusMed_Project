<?php

namespace App\Filament\Resources\RoleAssignments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables;
use Filament\Tables\Table;

class RoleAssignmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Usuario')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('role.name')
                    ->label('Rol')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tenant.name')
                    ->label('Clínica')
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('scope')
                    ->label('Ámbito')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'platform' => 'danger',
                        'group' => 'warning',
                        'tenant' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('assigned_at')
                    ->label('Asignado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('revoked_at')
                    ->label('Revocado')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('scope')
                    ->label('Ámbito')
                    ->options([
                        'platform' => 'Plataforma',
                        'group' => 'Grupo',
                        'tenant' => 'Clínica',
                    ]),
                Tables\Filters\SelectFilter::make('tenant_id')
                    ->label('Clínica')
                    ->relationship('tenant', 'name'),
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