<?php

namespace App\Actions\Inventory;

use App\Models\Inventory\StockItem;
use App\Models\Inventory\StockMovement;
use Illuminate\Support\Facades\DB;

final class RegisterStockMovementAction
{
    /**
     * Registra un movimiento de stock (entrada, salida, ajuste o devolución).
     *
     * @param string $tenantId
     * @param string $productId
     * @param string $movementType purchase | sale | adjustment | return
     * @param float $quantity Cantidad (positiva para entrada, negativa para salida en ajustes)
     * @param float|null $unitCost Costo unitario (para compras)
     * @param string|null $reference Referencia (número de factura, compra, etc.)
     * @return StockMovement
     * @throws \RuntimeException Si el stock resultante sería negativo
     */
    public function execute(
        string $tenantId,
        string $productId,
        string $movementType,
        float $quantity,
        ?float $unitCost = null,
        ?string $reference = null,
    ): StockMovement {
        return DB::transaction(function () use ($tenantId, $productId, $movementType, $quantity, $unitCost, $reference) {
            // 1. Buscar o crear el StockItem con bloqueo pesimista (D-84)
            $stockItem = StockItem::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (! $stockItem) {
                // Si no existe, crearlo con stock 0
                $stockItem = StockItem::create([
                    'tenant_id' => $tenantId,
                    'product_id' => $productId,
                    'current_stock' => 0,
                    'minimum_stock' => 0,
                ]);

                // Re-bloquear para consistencia
                $stockItem = StockItem::withoutGlobalScopes()
                    ->where('id', $stockItem->id)
                    ->lockForUpdate()
                    ->first();
            }

            // 2. Calcular el nuevo stock según el tipo de movimiento
            $delta = $this->calculateDelta($movementType, $quantity);
            $newStock = $stockItem->current_stock + $delta;

            // 3. Validar que no quede stock negativo (RN-IN-03)
            if ($newStock < 0) {
                throw new \RuntimeException(
                    "Stock insuficiente para el producto {$productId}. " .
                        "Stock actual: {$stockItem->current_stock}, movimiento: {$delta}."
                );
            }

            // 4. Crear el movimiento
            $movement = StockMovement::create([
                'tenant_id' => $tenantId,
                'stock_item_id' => $stockItem->id,
                'movement_type' => $movementType,
                'quantity' => abs($quantity),
                'unit_cost' => $unitCost,
                'reference' => $reference,
            ]);

            \App\Services\Reporting\AuditService::logStockMovement($movement);

            // 5. Actualizar el stock
            $stockItem->update(['current_stock' => $newStock]);

            return $movement->fresh();
        });
    }

    private function calculateDelta(string $movementType, float $quantity): float
    {
        return match ($movementType) {
            'purchase', 'return' => abs($quantity),      // entrada
            'sale' => -abs($quantity),                    // salida
            'adjustment' => $quantity,                    // positivo o negativo según el signo
            default => throw new \RuntimeException("Tipo de movimiento inválido: {$movementType}"),
        };
    }
}
