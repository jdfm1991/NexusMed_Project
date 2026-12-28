<?php

namespace App\Filament\Resources\CurrencyRates\Tables;

use App\Jobs\SyncBcvRateJob;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CurrencyRatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('currency_code')
                    ->label('Moneda')
                    ->badge(),
                TextColumn::make('rate')
                    ->label('Tasa (Bs)')
                    ->numeric(4)
                    ->sortable(),
                TextColumn::make('value_date')
                    ->label('Fecha Valor')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('source')
                    ->label('Fuente')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'bcv' => 'BCV',
                        'manual' => 'Manual',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'bcv' => 'success',
                        'manual' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
            ])
            ->defaultSort('value_date', 'desc')
            ->headerActions([
                Action::make('sync_bcv')
                    ->label('Sincronizar BCV')
                    ->icon('heroicon-o-arrow-path')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->action(function (): void {
                        SyncBcvRateJob::dispatch();

                        Notification::make()
                            ->title('Sincronización encolada')
                            ->body('La tasa del BCV se sincronizará en segundo plano.')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
