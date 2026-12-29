<?php

namespace Tests\Feature\Actions\Billing;

use App\Actions\Billing\IssueInvoiceAction;
use App\Models\Billing\Document;
use App\Models\Billing\DocumentLine;
use App\Models\Catalog\DistributionRule;
use App\Models\Catalog\Service;
use App\Models\Identity\Tenant;
use App\Models\Parties\Party;
use App\Models\Parties\PartyRole;
use Database\Factories\Identity\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\TenantTestHelper;
use Tests\TestCase;

class IssueInvoiceActionTest extends TestCase
{
    use RefreshDatabase;
    use TenantTestHelper;

    private Tenant $tenant;
    private Party $client;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = TenantFactory::new()->create();
        $this->setTenant($this->tenant);

        // Crear la secuencia de numeración
        \App\Models\Billing\NumberingSequence::create([
            'tenant_id' => $this->tenant->id,
            'document_type' => 'invoice',
            'series' => 'A',
            'next_number' => 1,
            'control_prefix' => '00-',
            'is_active' => true,
        ]);

        $this->client = Party::factory()->create(['type' => 'person']);
        PartyRole::factory()->create([
            'party_id' => $this->client->id,
            'tenant_id' => $this->tenant->id,
            'role' => 'patient',
        ]);

        $this->service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_usd' => 100,
            'tax_classification' => 'exempt',
            'concept_type' => 'medical_service',
        ]);
    }

    public function test_emite_factura_correctamente(): void
    {
        $document = Document::factory()->create([
            'tenant_id' => $this->tenant->id,
            'document_type' => 'invoice',
            'status' => 'draft',
            'client_party_id' => $this->client->id,
            'series' => 'A',
            'currency' => 'VES',
            'exchange_rate' => 550,
        ]);

        DocumentLine::factory()->create([
            'tenant_id' => $this->tenant->id,
            'document_id' => $document->id,
            'line_type' => 'clinic_income',
            'service_id' => $this->service->id,
            'description' => 'Consulta',
            'quantity' => 1,
            'unit_price_usd' => 100,
            'unit_price_ves' => 55000,
            'line_total' => 55000,
        ]);

        $action = app(IssueInvoiceAction::class);
        $issued = $action->execute($document->fresh());

        $this->assertEquals('issued', $issued->status);
        $this->assertNotNull($issued->number);
        $this->assertNotNull($issued->control_number);
        $this->assertNotNull($issued->issue_date);
    }

    public function test_falla_si_no_tiene_lineas(): void
    {
        $document = Document::factory()->create([
            'tenant_id' => $this->tenant->id,
            'document_type' => 'invoice',
            'status' => 'draft',
            'client_party_id' => $this->client->id,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('El documento no tiene líneas.');

        app(IssueInvoiceAction::class)->execute($document);
    }

    public function test_falla_si_no_tiene_cliente(): void
    {
        $document = Document::factory()->create([
            'tenant_id' => $this->tenant->id,
            'document_type' => 'invoice',
            'status' => 'draft',
            'client_party_id' => (string) \Illuminate\Support\Str::uuid(),
        ]);

        $this->expectException(\RuntimeException::class);

        app(IssueInvoiceAction::class)->execute($document);
    }

    public function test_falla_si_ya_esta_emitido(): void
    {
        $document = Document::factory()->create([
            'tenant_id' => $this->tenant->id,
            'document_type' => 'invoice',
            'status' => 'issued',
            'client_party_id' => $this->client->id,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('El documento no está en estado emitible');

        app(IssueInvoiceAction::class)->execute($document);
    }
}
