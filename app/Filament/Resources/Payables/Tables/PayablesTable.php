<?php

namespace App\Filament\Resources\Payables\Tables;

use App\Models\Finance\Payable;
use App\Models\Finance\PayablePayment;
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
use Illuminate\Support\Facades\DB;

class PayablesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('destination_type')
                    ->label('Destino')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'professional' => 'Profesional',
                        'supplier' => 'Proveedor',
                        'cashea' => 'Cashea',
                        'other' => 'Otro',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'professional' => 'info',
                        'supplier' => 'warning',
                        'cashea' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('destinationParty.name')
                    ->label('Beneficiario')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('amount')
                    ->label('Monto')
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
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'pending' => 'warning',
                        'partial' => 'info',
                        'paid' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('destination_type')
                    ->label('Destino')
                    ->options([
                        'professional' => 'Profesional',
                        'supplier' => 'Proveedor',
                        'cashea' => 'Cashea',
                        'other' => 'Otro',
                    ]),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'pending' => 'Pendiente',
                        'partial' => 'Parcial',
                        'paid' => 'Pagada',
                    ]),
            ])
            ->actions([
                EditAction::make(),
                Action::make('pay')
                    ->label('Pagar')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn(Payable $record): bool => in_array($record->status, ['pending', 'partial']) && $record->balance > 0)
                    ->form([
                        TextInput::make('amount')
                            ->label('Monto a Pagar')
                            ->numeric()
                            ->required()
                            ->default(fn(Payable $record) => $record->balance),
                        Select::make('payment_method')
                            ->label('Forma de Pago')
                            ->options([
                                'cash_ves' => 'Efectivo Bs',
                                'cash_usd' => 'Efectivo USD',
                                'transfer' => 'Transferencia',
                                'pos' => 'Punto de Venta',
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
                            ->default(550)
                            ->required(),
                        TextInput::make('reference')
                            ->label('Referencia')
                            ->nullable(),
                    ])
                    ->action(function (Payable $record, array $data): void {
                        try {
                            app(\App\Actions\Finance\RegisterPayablePaymentAction::class)->execute(
                                $record,
                                $data['amount'],
                                $data['payment_method'],
                                $data['currency'],
                                $data['exchange_rate'],
                                $data['reference'] ?? null,
                            );

                            Notification::make()
                                ->title('Pago registrado')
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
            ]);
    }
}
