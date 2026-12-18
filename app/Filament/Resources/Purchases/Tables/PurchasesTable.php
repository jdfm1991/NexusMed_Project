<?php

namespace App\Filament\Resources\Purchases\Tables;

use App\Actions\Inventory\RegisterStockMovementAction;
use App\Models\Finance\Payable;
use App\Models\Inventory\Purchase;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class PurchasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('supplier.name')
                    ->label('Proveedor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('purchase_date')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->money('VES')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'draft' => 'Borrador',
                        'confirmed' => 'Confirmada',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'draft' => 'gray',
                        'confirmed' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'draft' => 'Borrador',
                        'confirmed' => 'Confirmada',
                    ]),
            ])
            ->actions([
                EditAction::make()
                    ->visible(fn(Purchase $record): bool => $record->isDraft()),
                Action::make('confirm')
                    ->label('Confirmar Compra')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn(Purchase $record): bool => $record->isDraft())
                    ->requiresConfirmation()
                    ->action(function (Purchase $record): void {
                        try {
                            DB::transaction(function () use ($record) {
                                // Registrar movimientos de stock para cada ítem
                                $stockAction = app(RegisterStockMovementAction::class);

                                foreach ($record->items as $item) {
                                    $stockAction->execute(
                                        $record->tenant_id,
                                        $item->product_id,
                                        'purchase',
                                        $item->quantity,
                                        $item->unit_cost,
                                        "Compra {$record->id}",
                                    );
                                }

                                // Crear la CxP en FINANCE
                                Payable::create([
                                    'tenant_id' => $record->tenant_id,
                                    'destination_type' => 'supplier',
                                    'destination_party_id' => $record->supplier_party_id,
                                    'source_document_id' => null,
                                    'amount' => $record->total,
                                    'paid_amount' => 0,
                                    'balance' => $record->total,
                                    'status' => 'pending',
                                ]);

                                // Cambiar estado a confirmada
                                $record->update(['status' => 'confirmed']);
                            });

                            Notification::make()
                                ->title('Compra confirmada')
                                ->body('Se generaron los movimientos de stock y la CxP.')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al confirmar compra')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
