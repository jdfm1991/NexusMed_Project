<?php

namespace App\Actions\Inventory;

use App\Models\Finance\Payable;
use App\Models\Inventory\Purchase;
use App\Models\Inventory\PurchaseItem;
use App\Models\Parties\Party;
use Illuminate\Support\Facades\DB;

final class CreatePurchaseAction
{
    public function __construct(
        private readonly RegisterStockMovementAction $stockMovements,
    ) {}

    /**
     * Crea una compra a proveedor.
     *
     * @param string $tenantId
     * @param string $supplierPartyId
     * @param string $purchaseDate Fecha de compra (Y-m-d)
     * @param array $items Lista de ítems: [['product_id' => ..., 'quantity' => ..., 'unit_cost' => ...], ...]
     * @param string $currency Moneda de la compra (VES o USD)
     * @param bool $confirm Si true, confirma la compra (genera movimientos de stock y CxP)
     * @return Purchase
     * @throws \RuntimeException Si el proveedor no es válido o los ítems están vacíos
     */
    public function execute(
        string $tenantId,
        string $supplierPartyId,
        string $purchaseDate,
        array $items,
        string $currency = 'VES',
        bool $confirm = true,
    ): Purchase {
        if (empty($items)) {
            throw new \RuntimeException('La compra debe tener al menos un ítem.');
        }

        // Validar que el proveedor existe y tiene rol 'supplier' en el tenant
        $supplierRole = Party::find($supplierPartyId)?->partyRoles()
            ->where('tenant_id', $tenantId)
            ->where('role', 'supplier')
            ->where('is_active', true)
            ->exists();

        if (! $supplierRole) {
            throw new \RuntimeException('El proveedor no tiene rol de proveedor activo en este tenant.');
        }

        return DB::transaction(function () use ($tenantId, $supplierPartyId, $purchaseDate, $items, $currency, $confirm) {
            // 1. Calcular el total
            $total = collect($items)->sum(fn ($item) => $item['quantity'] * $item['unit_cost']);

            // 2. Crear la compra
            $purchase = Purchase::create([
                'tenant_id' => $tenantId,
                'supplier_party_id' => $supplierPartyId,
                'purchase_date' => $purchaseDate,
                'total' => $total,
                'currency' => $currency,
                'status' => $confirm ? 'confirmed' : 'draft',
            ]);

            // 3. Crear los ítems
            foreach ($items as $item) {
                PurchaseItem::create([
                    'tenant_id' => $tenantId,
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_cost' => $item['unit_cost'],
                ]);
            }

            // 4. Si se confirma, generar movimientos de stock y CxP
            if ($confirm) {
                $this->confirmPurchase($purchase, $tenantId, $items);
            }

            return $purchase->fresh();
        });
    }

    private function confirmPurchase(Purchase $purchase, string $tenantId, array $items): void
    {
        // 4a. Registrar movimientos de stock (entrada) para cada ítem
        foreach ($items as $item) {
            $this->stockMovements->execute(
                $tenantId,
                $item['product_id'],
                'purchase',
                $item['quantity'],
                $item['unit_cost'],
                "Compra {$purchase->id}",
            );
        }

        // 4b. Crear la CxP en FINANCE
        $this->createPayable($purchase, $tenantId);
    }

    private function createPayable(Purchase $purchase, string $tenantId): void
    {
        Payable::create([
            'tenant_id' => $tenantId,
            'destination_type' => 'supplier',
            'destination_party_id' => $purchase->supplier_party_id,
            'source_document_id' => null,
            'amount' => $purchase->total,
            'paid_amount' => 0,
            'balance' => $purchase->total,
            'status' => 'pending',
        ]);
    }
}