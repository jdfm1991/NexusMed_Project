<?php

namespace App\Filament\Resources\Payables\Tables;

use App\Models\Finance\Payable;
use App\Models\Finance\PayablePayment;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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
                            DB::transaction(function () use ($record, $data) {
                                $amount = $data['amount'];

                                if ($amount > $record->balance) {
                                    throw new \RuntimeException("El monto ({$amount}) excede el saldo ({$record->balance}).");
                                }

                                PayablePayment::create([
                                    'tenant_id' => $record->tenant_id,
                                    'payable_id' => $record->id,
                                    'cash_movement_id' => null, // TODO: registrar en CashMovement en Bloque 7
                                    'amount' => $amount,
                                    'exchange_rate' => $data['exchange_rate'],
                                ]);

                                $newPaid = $record->paid_amount + $amount;
                                $newBalance = $record->balance - $amount;

                                $record->update([
                                    'paid_amount' => $newPaid,
                                    'balance' => $newBalance,
                                    'status' => $newBalance <= 0 ? 'paid' : 'partial',
                                ]);
                            });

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
