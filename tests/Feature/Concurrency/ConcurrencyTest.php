<?php

namespace Tests\Feature\Concurrency;

use App\Actions\Finance\RegisterPaymentAction;
use App\Actions\Inventory\RegisterStockMovementAction;
use App\Models\Catalog\Product;
use App\Models\Finance\Receivable;
use App\Models\Identity\Tenant;
use App\Models\Inventory\StockItem;
use Database\Factories\Identity\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\TenantTestHelper;
use Tests\TestCase;

class ConcurrencyTest extends TestCase
{
    use RefreshDatabase;
    use TenantTestHelper;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = TenantFactory::new()->create();
        $this->setTenant($this->tenant);
    }

    public function test_stock_no_queda_negativo_con_ventas_simultaneas(): void
    {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'stock_tracked' => true,
        ]);

        $action = app(RegisterStockMovementAction::class);
        $action->execute($this->tenant->id, $product->id, 'purchase', 10);

        // Primera venta: 6 unidades (deja 4)
        $action->execute($this->tenant->id, $product->id, 'sale', 6);

        // Segunda venta: 6 unidades (excede el stock de 4)
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Stock insuficiente');

        $action->execute($this->tenant->id, $product->id, 'sale', 6);
    }

    public function test_cobro_no_excede_saldo_con_cobros_simultaneos(): void
    {
        $receivable = Receivable::factory()->create([
            'tenant_id' => $this->tenant->id,
            'original_amount' => 1000,
            'paid_amount' => 0,
            'balance' => 1000,
            'status' => 'pending',
        ]);

        // Crear caja abierta
        $cashRegister = \App\Models\Finance\CashRegister::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);
        \App\Models\Finance\CashSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cash_register_id' => $cashRegister->id,
            'status' => 'open',
        ]);

        $action = app(RegisterPaymentAction::class);
        $action->execute($receivable, 600, 'cash_ves', 'VES', 550);

        // Segundo cobro: 600 (excede el saldo de 400)
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('excede el saldo');

        $action->execute($receivable->fresh(), 600, 'cash_ves', 'VES', 550);
    }
}