<?php

namespace App\Filament\Resources\Receivables\Tables;

use App\Actions\Finance\RegisterPaymentAction;
use App\Models\Finance\Receivable;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReceivablesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('source_type')
                    ->label('Fuente')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'patient' => 'Paciente',
                        'insurer' => 'Aseguradora',
                        'cashea' => 'Cashea',
                        'company' => 'Empresa',
                        default => $state,
                    }),
                TextColumn::make('sourceParty.name')
                    ->label('Cliente')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('original_amount')
                    ->label('Original')
                    ->money('VES')
                    ->sortable(),
                TextColumn::make('paid_amount')
                    ->label('Pagado')
                    ->money('VES')
                    ->sortable(),
                TextColumn::make('balance')
                    ->label('Saldo')
                    ->money('VES')
                    ->sortable()
                    ->color(fn($state) => $state > 0 ? 'warning' : 'success'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'pending' => 'Pendiente',
                        'partial' => 'Parcial',
                        'paid' => 'Pagada',
                        'negotiation' => 'En Negociación',
                        'uncollectible' => 'Incobrable',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'pending' => 'warning',
                        'partial' => 'info',
                        'paid' => 'success',
                        'negotiation' => 'warning',
                        'uncollectible' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('due_date')
                    ->label('Vence')
                    ->date('d/m/Y')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('source_type')
                    ->label('Fuente')
                    ->options([
                        'patient' => 'Paciente',
                        'insurer' => 'Aseguradora',
                        'cashea' => 'Cashea',
                        'company' => 'Empresa',
                    ]),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'pending' => 'Pendiente',
                        'partial' => 'Parcial',
                        'paid' => 'Pagada',
                        'negotiation' => 'En Negociación',
                        'uncollectible' => 'Incobrable',
                    ]),
            ])
            ->actions([
                EditAction::make(),
                Action::make('pay')
                    ->label('Cobrar')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn(Receivable $record): bool => in_array($record->status, ['pending', 'partial']) && $record->balance > 0)
                    ->form([
                        TextInput::make('amount')
                            ->label('Monto')
                            ->numeric()
                            ->required()
                            ->default(fn(Receivable $record) => $record->balance),
                        Select::make('payment_method')
                            ->label('Forma de Pago')
                            ->options([
                                'cash_ves' => 'Efectivo Bs',
                                'cash_usd' => 'Efectivo USD',
                                'transfer' => 'Transferencia',
                                'pos' => 'Punto de Venta',
                                'cashea' => 'Cashea',
                                'other' => 'Otro',
                            ])
                            ->required(),
                        Select::make('currency')
                            ->label('Moneda')
                            ->options([
                                'VES' => 'Bolívares',
                                'USD' => 'Dólares',
                            ])
                            ->default('VES')
                            ->required(),
                        TextInput::make('exchange_rate')
                            ->label('Tasa de Cambio')
                            ->numeric()
                            ->default(550),
                        TextInput::make('reference')
                            ->label('Referencia')
                            ->nullable(),
                    ])
                    ->action(function (Receivable $record, array $data): void {
                        try {
                            app(RegisterPaymentAction::class)->execute(
                                $record,
                                $data['amount'],
                                $data['payment_method'],
                                $data['currency'],
                                $data['exchange_rate'],
                                $data['reference'] ?? null,
                            );

                            Notification::make()
                                ->title('Cobro registrado')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al cobrar')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
