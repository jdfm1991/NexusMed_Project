<?php

namespace App\Filament\Resources\Settlements\Tables;

use App\Actions\Payroll\PaySettlementAction;
use App\Actions\Payroll\SettleFeesAction;
use App\Models\Parties\Party;
use App\Models\Payroll\Settlement;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SettlementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('professional.name')
                    ->label('Profesional')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('period_start')
                    ->label('Inicio')
                    ->date('d/m/Y'),
                TextColumn::make('period_end')
                    ->label('Fin')
                    ->date('d/m/Y'),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('VES')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'draft' => 'Borrador',
                        'confirmed' => 'Confirmada',
                        'paid' => 'Pagada',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'draft' => 'gray',
                        'confirmed' => 'info',
                        'paid' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'draft' => 'Borrador',
                        'confirmed' => 'Confirmada',
                        'paid' => 'Pagada',
                    ]),
            ])
            ->actions([
                EditAction::make(),
                Action::make('confirm')
                    ->label('Confirmar')
                    ->icon('heroicon-o-check')
                    ->color('info')
                    ->visible(fn(Settlement $record): bool => $record->status === 'draft')
                    ->requiresConfirmation()
                    ->action(function (Settlement $record): void {
                        $record->update(['status' => 'confirmed']);

                        Notification::make()
                            ->title('Liquidación confirmada')
                            ->success()
                            ->send();
                    }),
                Action::make('pay')
                    ->label('Pagar')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn(Settlement $record): bool => $record->status === 'confirmed')
                    ->requiresConfirmation()
                    ->action(function (Settlement $record): void {
                        try {
                            app(PaySettlementAction::class)->execute($record);

                            Notification::make()
                                ->title('Liquidación pagada')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al pagar')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->headerActions([
                Action::make('settle')
                    ->label('Liquidar Honorarios')
                    ->icon('heroicon-o-calculator')
                    ->color('primary')
                    ->form([
                       Select::make('professional_party_id')
                            ->label('Profesional')
                            ->options(
                                Party::whereHas('partyRoles', function ($query) {
                                    $query->where('role', 'professional');
                                })->pluck('name', 'id')
                            )
                            ->searchable()
                            ->required(),
                       DatePicker::make('period_start')
                            ->label('Inicio del Período')
                            ->required()
                            ->default(now()->startOfMonth()),
                       DatePicker::make('period_end')
                            ->label('Fin del Período')
                            ->required()
                            ->default(now()->endOfMonth()),
                    ])
                    ->action(function (array $data): void {
                        try {
                            $tenantId = session('current_tenant_id') ?? auth()->user()->roleAssignments()->first()?->tenant_id;

                            app(SettleFeesAction::class)->execute(
                                $tenantId,
                                $data['professional_party_id'],
                                $data['period_start'],
                                $data['period_end'],
                            );

                            Notification::make()
                                ->title('Liquidación creada')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al liquidar')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
