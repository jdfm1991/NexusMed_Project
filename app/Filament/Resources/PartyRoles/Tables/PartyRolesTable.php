<?php

namespace App\Filament\Resources\PartyRoles\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PartyRolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('party.name')
                    ->label('Persona / Organización')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role')
                    ->label('Rol')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'patient' => 'Paciente',
                        'fiscal_client' => 'Cliente Fiscal',
                        'insurer' => 'Aseguradora',
                        'company' => 'Empresa Convenio',
                        'professional' => 'Profesional',
                        'supplier' => 'Proveedor',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'patient' => 'info',
                        'fiscal_client' => 'success',
                        'insurer' => 'warning',
                        'company' => 'primary',
                        'professional' => 'danger',
                        'supplier' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('tenant.name')
                    ->label('Clínica')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Activo'),
                SelectFilter::make('role')
                    ->label('Rol')
                    ->options([
                        'patient' => 'Paciente',
                        'fiscal_client' => 'Cliente Fiscal',
                        'insurer' => 'Aseguradora',
                        'company' => 'Empresa Convenio',
                        'professional' => 'Profesional',
                        'supplier' => 'Proveedor',
                    ]),
                SelectFilter::make('tenant_id')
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
