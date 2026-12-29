<?php

namespace Tests\Feature\Integration;

use App\Actions\Billing\IssueInvoiceAction;
use App\Actions\Finance\OpenCashSessionAction;
use App\Actions\Finance\RegisterPaymentAction;
use App\Actions\Payroll\PaySettlementAction;
use App\Actions\Payroll\SettleFeesAction;
use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Billing\NumberingSequence;
use App\Models\Billing\PrintResponse;
use App\Models\Catalog\DistributionRule;
use App\Models\Catalog\Service;
use App\Models\Finance\CashMovement;
use App\Models\Finance\CashRegister;
use App\Models\Finance\Payable;
use App\Models\Finance\PayablePayment;
use App\Models\Finance\Receivable;
use App\Models\Finance\ReceivablePayment;
use App\Models\Identity\Tenant;
use App\Models\Identity\User;
use App\Models\Parties\Party;
use App\Models\Parties\PartyRole;
use App\Models\Parties\ProfessionalSpecialty;
use App\Models\Parties\Specialty;
use App\Models\Payroll\Fee;
use App\Models\Payroll\Settlement;
use App\Models\Reporting\AuditEvent;
use App\Services\Reporting\SalesBookService;
use Database\Factories\Identity\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\TenantTestHelper;
use Tests\TestCase;

class FullFlowIntegrationTest extends TestCase
{
    use RefreshDatabase;
    use TenantTestHelper;

    private Tenant $tenant;
    private User $user;
    private Party $client;
    private Party $professional;
    private Service $service;
    private DistributionRule $distributionRule;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Tenant
        $this->tenant = TenantFactory::new()->create();
        $this->setTenant($this->tenant);

        // 2. Usuario
        $this->user = User::factory()->create(['is_super_admin' => true]);

        // 3. Cliente (paciente)
        $this->client = Party::factory()->create(['type' => 'person']);
        PartyRole::factory()->create([
            'party_id' => $this->client->id,
            'tenant_id' => $this->tenant->id,
            'role' => 'patient',
        ]);

        // 4. Profesional (especialista)
        $this->professional = Party::factory()->create(['type' => 'person']);
        $professionalRole = PartyRole::factory()->create([
            'party_id' => $this->professional->id,
            'tenant_id' => $this->tenant->id,
            'role' => 'professional',
        ]);

        // 5. Especialidad y asignación al profesional
        $specialty = Specialty::firstOrCreate(['name' => 'Radiología'], ['is_active' => true]);
        ProfessionalSpecialty::create([
            'party_role_id' => $professionalRole->id,
            'specialty_id' => $specialty->id,
            'tenant_id' => $this->tenant->id,
        ]);

        // 6. Servicio con regla de distribución
        $this->service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_usd' => 100,
            'tax_classification' => 'exempt',
            'concept_type' => 'medical_service',
        ]);

        $this->distributionRule = DistributionRule::create([
            'tenant_id' => $this->tenant->id,
            'service_id' => $this->service->id,
            'component_type' => 'specialist',
            'specialty_id' => $specialty->id,
            'percentage' => 25,
            'is_active' => true,
        ]);

        // 7. Secuencia de numeración
        NumberingSequence::create([
            'tenant_id' => $this->tenant->id,
            'document_type' => 'invoice',
            'series' => 'A',
            'next_number' => 1,
            'control_prefix' => '00-',
            'is_active' => true,
        ]);

        // 8. Caja registradora
        CashRegister::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Caja Principal',
            'is_active' => true,
        ]);

        // 9. Servicio de factura administrativa (necesario para PaySettlementAction)
        Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'code' => 'ADM-HON',
            'name' => 'Factura Administrativa por Honorarios',
            'price_usd' => 0,
            'tax_classification' => 'taxed',
            'concept_type' => 'administrative_fee',
            'is_active' => true,
        ]);
    }

    public function test_flujo_completo_de_facturacion(): void
    {
        // ============================================
        // PASO 1: Abrir caja
        // ============================================
        $cashRegister = CashRegister::where('tenant_id', $this->tenant->id)->first();
        $cashSession = app(OpenCashSessionAction::class)->execute(
            $this->tenant->id,
            $cashRegister->id,
            $this->user->id,
        );

        $this->assertEquals('open', $cashSession->status);

        // ============================================
        // PASO 2: Crear borrador de factura con 2 líneas
        // ============================================
        $document = Document::create([
            'tenant_id' => $this->tenant->id,
            'document_type' => 'invoice',
            'status' => 'draft',
            'client_party_id' => $this->client->id,
            'series' => 'A',
            'currency' => 'VES',
            'exchange_rate' => 550,
        ]);

        // Línea de ingreso de la clínica (65%)
        DocumentLine::create([
            'tenant_id' => $this->tenant->id,
            'document_id' => $document->id,
            'line_type' => 'clinic_income',
            'service_id' => $this->service->id,
            'description' => 'Tomografía — Clínica',
            'quantity' => 1,
            'unit_price_usd' => 65,
            'unit_price_ves' => 35750,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 35750,
        ]);

        // Línea de honorario del especialista (25%)
        DocumentLine::create([
            'tenant_id' => $this->tenant->id,
            'document_id' => $document->id,
            'line_type' => 'professional_fee',
            'service_id' => $this->service->id,
            'professional_party_id' => $this->professional->id,
            'distribution_rule_id' => $this->distributionRule->id,
            'description' => 'Tomografía — Honorario Especialista',
            'quantity' => 1,
            'unit_price_usd' => 25,
            'unit_price_ves' => 13750,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 13750,
        ]);

        $document->update([
            'subtotal' => 49500,
            'tax_total' => 0,
            'total' => 49500,
        ]);

        // ============================================
        // PASO 3: Emitir factura
        // ============================================
        $issued = app(IssueInvoiceAction::class)->execute($document->fresh());

        $this->assertEquals('issued', $issued->status);
        $this->assertNotNull($issued->number);
        $this->assertNotNull($issued->control_number);

        // Verificar efectos: Fee, Receivable, AuditEvent, PrintResponse
        $this->assertEquals(1, Fee::where('document_id', $issued->id)->count());
        $this->assertEquals(1, Receivable::where('document_id', $issued->id)->count());
        $this->assertEquals(1, PrintResponse::where('document_id', $issued->id)->count());
        $this->assertGreaterThan(0, AuditEvent::where('action', 'invoice.issued')->count());

        $fee = Fee::where('document_id', $issued->id)->first();
        $this->assertEquals('specialist', $fee->component_type);
        $this->assertEquals(25, $fee->percentage);
        $this->assertEquals(13750, $fee->amount_ves);
        $this->assertEquals('pending', $fee->status);

        // ============================================
        // PASO 4: Cobrar factura
        // ============================================
        $receivable = Receivable::where('document_id', $issued->id)->first();

        $payment = app(RegisterPaymentAction::class)->execute(
            $receivable,
            49500,
            'cash_ves',
            'VES',
            550,
            'REF-001',
        );

        $this->assertEquals(0, $receivable->fresh()->balance);
        $this->assertEquals('paid', $receivable->fresh()->status);
        $this->assertEquals(1, CashMovement::where('cash_session_id', $cashSession->id)->where('movement_type', 'in')->count());
        $this->assertEquals(1, ReceivablePayment::where('receivable_id', $receivable->id)->count());

        // ============================================
        // PASO 5: Liquidar honorarios
        // ============================================
        $settlement = app(SettleFeesAction::class)->execute(
            $this->tenant->id,
            $this->professional->id,
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
        );

        $this->assertEquals('draft', $settlement->status);
        $this->assertEquals(13750, $settlement->total_amount);
        $this->assertEquals(1, $settlement->items()->count());
        $this->assertEquals('settled', $fee->fresh()->status);

        // ============================================
        // PASO 6: Confirmar y pagar liquidación
        // ============================================
        $settlement->update(['status' => 'confirmed']);

        $paid = app(PaySettlementAction::class)->execute($settlement->fresh());

        $this->assertEquals('paid', $paid->status);
        $this->assertEquals('paid', $fee->fresh()->status);

        // Verificar factura administrativa
        $adminInvoice = Document::where('client_party_id', $this->professional->id)
            ->where('document_type', 'invoice')
            ->where('status', 'issued')
            ->latest()
            ->first();
        $this->assertNotNull($adminInvoice);

        // Verificar CxP al profesional
        $payable = Payable::where('destination_party_id', $this->professional->id)
            ->where('destination_type', 'professional')
            ->latest()
            ->first();
        $this->assertNotNull($payable);

        // Verificar PayablePayment y CashMovement de salida
        $this->assertEquals(1, PayablePayment::where('payable_id', $payable->id)->count());
        $this->assertEquals(1, CashMovement::where('cash_session_id', $cashSession->id)->where('movement_type', 'out')->count());

        // ============================================
        // PASO 7: Verificar auditoría
        // ============================================
        $this->assertGreaterThan(0, AuditEvent::where('action', 'invoice.issued')->count());
        $this->assertGreaterThan(0, AuditEvent::where('action', 'payment.registered')->count());
        $this->assertGreaterThan(0, AuditEvent::where('action', 'settlement.paid')->count());

        // ============================================
        // PASO 8: Verificar Libro de Ventas
        // ============================================
        $salesBook = app(SalesBookService::class)->generate(
            $this->tenant->id,
            now()->format('Y-m'),
        );

        // Verificar que hay 2 facturas: la de Tomografía y la administrativa
        $this->assertEquals(2, $salesBook['summary']['total_invoices']);

        // Verificar el total general (49500 + 1595 = 51095)
        $this->assertEquals(51095, $salesBook['summary']['total_invoices_amount']);

        // Verificar que la factura de Tomografía está en el libro
        $tomografiaInvoice = collect($salesBook['documents'])
            ->firstWhere('client_rif', $this->client->tax_id);
        $this->assertNotNull($tomografiaInvoice);
        $this->assertEquals(49500, $tomografiaInvoice['total']);

        // Verificar que la factura administrativa está en el libro
        $adminInvoice = collect($salesBook['documents'])
            ->firstWhere('client_rif', $this->professional->tax_id);
        $this->assertNotNull($adminInvoice);
        $this->assertEquals(1595, $adminInvoice['total']);
    }
}
