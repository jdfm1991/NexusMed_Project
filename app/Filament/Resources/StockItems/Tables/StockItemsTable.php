<?php

namespace App\Filament\Resources\StockItems\Tables;

use App\Actions\Inventory\RegisterStockMovementAction;
use App\Models\Inventory\StockItem;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StockItemsTable
{
    public static function configure(Table $table): Table
    {
         return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label('Producto')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('current_stock')
                    ->label('Stock Actual')
                    ->numeric(4)
                    ->sortable()
                    ->color(fn (StockItem $record): string => $record->isOutOfStock() ? 'danger' : ($record->isBelowMinimum() ? 'warning' : 'success')),
                TextColumn::make('minimum_stock')
                    ->label('Stock Mínimo')
                    ->numeric(4)
                    ->sortable(),
                IconColumn::make('is_below_minimum')
                    ->label('Alerta')
                    ->boolean()
                    ->getStateUsing(fn (StockItem $record): bool => $record->isBelowMinimum()),
            ])
            ->filters([
                TernaryFilter::make('below_minimum')
                    ->label('Bajo Stock Mínimo')
                    ->queries(
                        true: fn ($query) => $query->whereColumn('current_stock', '<', 'minimum_stock'),
                        false: fn ($query) => $query->whereColumn('current_stock', '>=', 'minimum_stock'),
                    ),
            ])
            ->actions([
                EditAction::make(),
                Action::make('movement')
                    ->label('Registrar Movimiento')
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('primary')
                    ->form([
                        Select::make('movement_type')
                            ->label('Tipo de Movimiento')
                            ->options([
                                'purchase' => 'Compra (Entrada)',
                                'sale' => 'Venta (Salida)',
                                'adjustment' => 'Ajuste',
                                'return' => 'Devolución (Entrada)',
                            ])
                            ->required(),
                        TextInput::make('quantity')
                            ->label('Cantidad')
                            ->numeric()
                            ->required()
                            ->minValue(0.01),
                        TextInput::make('unit_cost')
                            ->label('Costo Unitario')
                            ->numeric()
                            ->nullable(),
                        TextInput::make('reference')
                            ->label('Referencia')
                            ->nullable(),
                    ])
                    ->action(function (StockItem $record, array $data): void {
                        try {
                            $quantity = $data['quantity'];
                            if ($data['movement_type'] === 'adjustment') {
                                // Permitir ajuste negativo
                                $quantity = $record->current_stock < $quantity ? -$quantity : $quantity;
                            }

                            app(RegisterStockMovementAction::class)->execute(
                                $record->tenant_id,
                                $record->product_id,
                                $data['movement_type'],
                                $quantity,
                                $data['unit_cost'] ?? null,
                                $data['reference'] ?? null,
                            );

                            Notification::make()
                                ->title('Movimiento registrado')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al registrar movimiento')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('kardex')
                    ->label('Ver Kardex')
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->modalContent(fn (StockItem $record) => view('filament.partials.kardex', [
                        'movements' => $record->movements()->orderBy('created_at')->get(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
            ]);
    }
}
