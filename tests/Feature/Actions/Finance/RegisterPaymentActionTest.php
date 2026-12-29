<?php

namespace Tests\Feature\Actions\Finance;

use App\Actions\Finance\RegisterPaymentAction;
use App\Models\Finance\CashRegister;
use App\Models\Finance\CashSession;
use App\Models\Finance\Receivable;
use App\Models\Identity\Tenant;
use App\Models\Identity\User;
use Database\Factories\Identity\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\TenantTestHelper;
use Tests\TestCase;

class RegisterPaymentActionTest extends TestCase
{
    use RefreshDatabase;
    use TenantTestHelper;

    private Tenant $tenant;
    private Receivable $receivable;
    private CashSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = TenantFactory::new()->create();
        $this->setTenant($this->tenant);

        $user = User::factory()->create(['is_super_admin' => true]);

        $cashRegister = CashRegister::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);

        $this->session = CashSession::factory()->create([
            'tenant_id' => $this->tenant->id,
            'cash_register_id' => $cashRegister->id,
            'opened_by' => $user->id,
            'status' => 'open',
        ]);

        $this->receivable = Receivable::factory()->create([
            'tenant_id' => $this->tenant->id,
            'original_amount' => 1000,
            'paid_amount' => 0,
            'balance' => 1000,
            'status' => 'pending',
        ]);
    }

    public function test_registra_cobro_parcial(): void
    {
        $action = app(RegisterPaymentAction::class);
        $payment = $action->execute($this->receivable, 400, 'cash_ves', 'VES', 550);

        $this->assertEquals(400, $payment->amount);
        $this->assertEquals(600, $this->receivable->fresh()->balance);
        $this->assertEquals('partial', $this->receivable->fresh()->status);
    }

    public function test_registra_cobro_total(): void
    {
        $action = app(RegisterPaymentAction::class);
        $action->execute($this->receivable, 1000, 'cash_ves', 'VES', 550);

        $this->assertEquals(0, $this->receivable->fresh()->balance);
        $this->assertEquals('paid', $this->receivable->fresh()->status);
    }

    public function test_falla_si_monto_excede_saldo(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('excede el saldo');

        app(RegisterPaymentAction::class)->execute($this->receivable, 1500, 'cash_ves', 'VES', 550);
    }

    public function test_falla_si_no_hay_caja_abierta(): void
    {
        $this->session->update(['status' => 'closed']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No hay una sesión de caja abierta');

        app(RegisterPaymentAction::class)->execute($this->receivable, 400, 'cash_ves', 'VES', 550);
    }
}