<?php

namespace Tests\Feature\Actions\Inventory;

use App\Actions\Inventory\RegisterStockMovementAction;
use App\Models\Catalog\Product;
use App\Models\Identity\Tenant;
use App\Models\Inventory\StockItem;
use Database\Factories\Identity\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\TenantTestHelper;
use Tests\TestCase;

class RegisterStockMovementActionTest extends TestCase
{
    use RefreshDatabase;
    use TenantTestHelper;

    private Tenant $tenant;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = TenantFactory::new()->create();
        $this->setTenant($this->tenant);

        $this->product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'stock_tracked' => true,
        ]);
    }

    public function test_registra_compra(): void
    {
        $action = app(RegisterStockMovementAction::class);
        $movement = $action->execute($this->tenant->id, $this->product->id, 'purchase', 100, 15.00);

        $this->assertEquals(100, $movement->quantity);
        $this->assertEquals(100, StockItem::where('product_id', $this->product->id)->first()->current_stock);
    }

    public function test_registra_venta(): void
    {
        $action = app(RegisterStockMovementAction::class);
        $action->execute($this->tenant->id, $this->product->id, 'purchase', 100);
        $action->execute($this->tenant->id, $this->product->id, 'sale', 30);

        $this->assertEquals(70, StockItem::where('product_id', $this->product->id)->first()->current_stock);
    }

    public function test_falla_si_stock_insuficiente(): void
    {
        $action = app(RegisterStockMovementAction::class);
        $action->execute($this->tenant->id, $this->product->id, 'purchase', 10);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Stock insuficiente');

        $action->execute($this->tenant->id, $this->product->id, 'sale', 20);
    }
}