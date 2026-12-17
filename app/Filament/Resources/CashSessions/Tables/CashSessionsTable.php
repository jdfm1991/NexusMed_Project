<?php

namespace App\Filament\Resources\CashSessions\Tables;

use App\Actions\Finance\AuditCashSessionAction;
use App\Actions\Finance\CloseCashSessionAction;
use App\Actions\Finance\OpenCashSessionAction;
use App\Models\Finance\CashRegister;
use App\Models\Finance\CashSession;
use App\Services\Finance\CashSessionTotalsService;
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

class CashSessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('cashRegister.name')
                    ->label('Caja')
                    ->searchable(),
                TextColumn::make('openedBy.name')
                    ->label('Abierta por')
                    ->searchable(),
                TextColumn::make('opened_at')
                    ->label('Apertura')
                    ->dateTime('d/m/Y H:i'),
                TextColumn::make('closed_at')
                    ->label('Cierre')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'open' => 'Abierta',
                        'closed' => 'Cerrada',
                        'audited' => 'Auditada',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'open' => 'success',
                        'closed' => 'warning',
                        'audited' => 'info',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'open' => 'Abierta',
                        'closed' => 'Cerrada',
                        'audited' => 'Auditada',
                    ]),
            ])
            ->actions([
                Action::make('close')
                    ->label('Cerrar Caja')
                    ->icon('heroicon-o-lock-closed')
                    ->color('warning')
                    ->visible(fn(CashSession $record): bool => $record->isOpen())
                    ->requiresConfirmation()
                    ->action(function (CashSession $record): void {
                        try {
                            app(CloseCashSessionAction::class)->execute($record, auth()->id());

                            Notification::make()
                                ->title('Caja cerrada')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al cerrar caja')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('audit')
                    ->label('Arqueo')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('info')
                    ->visible(fn(CashSession $record): bool => $record->isClosed())
                    ->form(function (CashSession $record) {
                        $totals = app(CashSessionTotalsService::class)->expectedTotals($record);
                        $fields = [];

                        foreach ($totals as $method => $expected) {
                            $fields[] = TextInput::make("audit_data.{$method}.expected")
                                ->label("Esperado ({$method})")
                                ->numeric()
                                ->default($expected)
                                ->disabled();
                            $fields[] = TextInput::make("audit_data.{$method}.actual")
                                ->label("Real ({$method})")
                                ->numeric()
                                ->required();
                        }

                        return $fields;
                    })
                    ->action(function (CashSession $record, array $data): void {
                        try {
                            $totals = app(CashSessionTotalsService::class)->expectedTotals($record);
                            $auditData = [];

                            foreach ($totals as $method => $expected) {
                                $actual = $data['audit_data'][$method]['actual'] ?? 0;
                                $auditData[$method] = [
                                    'expected' => $expected,
                                    'actual' => $actual,
                                    'difference' => $actual - $expected,
                                ];
                            }

                            app(AuditCashSessionAction::class)->execute($record, auth()->id(), $auditData);

                            Notification::make()
                                ->title('Arqueo registrado')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al registrar arqueo')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->headerActions([
                Action::make('open')
                    ->label('Abrir Caja')
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->form([
                        Select::make('cash_register_id')
                            ->label('Caja')
                            ->options(CashRegister::where('is_active', true)->pluck('name', 'id'))
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        try {
                            $tenantId = session('current_tenant_id');
                            app(OpenCashSessionAction::class)->execute($tenantId, $data['cash_register_id'], auth()->id());

                            Notification::make()
                                ->title('Caja abierta')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al abrir caja')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
