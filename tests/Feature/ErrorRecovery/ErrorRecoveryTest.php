<?php

namespace Tests\Feature\ErrorRecovery;

use App\Actions\Billing\IssueInvoiceAction;
use App\Actions\Finance\RegisterPaymentAction;
use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Billing\NumberingSequence;
use App\Models\Catalog\Product;
use App\Models\Catalog\Service;
use App\Models\Finance\CashRegister;
use App\Models\Finance\CashSession;
use App\Models\Finance\Receivable;
use App\Models\Identity\Tenant;
use App\Models\Identity\User;
use App\Models\Parties\Party;
use App\Models\Parties\PartyRole;
use Database\Factories\Identity\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\TenantTestHelper;
use Tests\TestCase;

class ErrorRecoveryTest extends TestCase
{
    use RefreshDatabase;
    use TenantTestHelper;

    private Tenant $tenant;
    private Party $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = TenantFactory::new()->create();
        $this->setTenant($this->tenant);

        $this->client = Party::factory()->create(['type' => 'person']);
        PartyRole::factory()->create([
            'party_id' => $this->client->id,
            'tenant_id' => $this->tenant->id,
            'role' => 'patient',
        ]);
    }

    public function test_emision_sin_secuencia_de_numeracion_falla(): void
    {
        $service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_usd' => 100,
            'tax_classification' => 'exempt',
        ]);

        $document = Document::create([
            'tenant_id' => $this->tenant->id,
            'document_type' => 'invoice',
            'status' => 'draft',
            'client_party_id' => $this->client->id,
            'series' => 'A',
            'currency' => 'VES',
            'exchange_rate' => 550,
        ]);

        DocumentLine::create([
            'tenant_id' => $this->tenant->id,
            'document_id' => $document->id,
            'line_type' => 'clinic_income',
            'service_id' => $service->id,
            'description' => 'Consulta',
            'quantity' => 1,
            'unit_price_usd' => 100,
            'unit_price_ves' => 55000,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 55000,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No hay secuencia de numeración activa');

        app(IssueInvoiceAction::class)->execute($document);
    }

    public function test_cobro_sin_caja_abierta_falla(): void
    {
        $receivable = Receivable::factory()->create([
            'tenant_id' => $this->tenant->id,
            'original_amount' => 1000,
            'paid_amount' => 0,
            'balance' => 1000,
            'status' => 'pending',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No hay una sesión de caja abierta');

        app(RegisterPaymentAction::class)->execute($receivable, 400, 'cash_ves', 'VES', 550);
    }

    public function test_mock_rechazado_deja_documento_en_ready(): void
    {
        // Configurar Mock en escenario rejected
        config(['mock_printer.default_scenario' => 'rejected']);

        NumberingSequence::create([
            'tenant_id' => $this->tenant->id,
            'document_type' => 'invoice',
            'series' => 'A',
            'next_number' => 1,
            'control_prefix' => '00-',
            'is_active' => true,
        ]);

        $service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_usd' => 100,
            'tax_classification' => 'exempt',
        ]);

        $document = Document::create([
            'tenant_id' => $this->tenant->id,
            'document_type' => 'invoice',
            'status' => 'draft',
            'client_party_id' => $this->client->id,
            'series' => 'A',
            'currency' => 'VES',
            'exchange_rate' => 550,
        ]);

        DocumentLine::create([
            'tenant_id' => $this->tenant->id,
            'document_id' => $document->id,
            'line_type' => 'clinic_income',
            'service_id' => $service->id,
            'description' => 'Consulta',
            'quantity' => 1,
            'unit_price_usd' => 100,
            'unit_price_ves' => 55000,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 55000,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('El Mock rechazó el documento');

        app(IssueInvoiceAction::class)->execute($document);

        // Verificar que el documento volvió a 'ready' (o 'draft')
        $this->assertEquals('ready', $document->fresh()->status);
    }
}