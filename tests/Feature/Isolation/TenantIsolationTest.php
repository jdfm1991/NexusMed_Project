<?php

namespace Tests\Feature\Isolation;

use App\Models\Billing\Document;
use App\Models\Identity\Tenant;
use App\Models\Parties\Party;
use App\Models\Parties\PartyRole;
use Database\Factories\Identity\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Helpers\RlsTestHelper;
use Tests\Helpers\TenantTestHelper;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;
    use RlsTestHelper;
    use TenantTestHelper;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private Party $clientA;
    private Party $clientB;
    private Document $docA;
    private Document $docB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enableRlsForAllTables();

        $this->tenantA = TenantFactory::new()->create(['name' => 'Clínica A']);
        $this->tenantB = TenantFactory::new()->create(['name' => 'Clínica B']);

        // Cliente A + PartyRole A (establecer tenant A antes del INSERT)
        $this->clientA = Party::factory()->create(['type' => 'person', 'name' => 'Cliente A']);
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$this->tenantA->id]);
        PartyRole::factory()->create([
            'party_id' => $this->clientA->id,
            'tenant_id' => $this->tenantA->id,
            'role' => 'patient',
        ]);

        // Cliente B + PartyRole B (establecer tenant B antes del INSERT)
        $this->clientB = Party::factory()->create(['type' => 'person', 'name' => 'Cliente B']);
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$this->tenantB->id]);
        PartyRole::factory()->create([
            'party_id' => $this->clientB->id,
            'tenant_id' => $this->tenantB->id,
            'role' => 'patient',
        ]);

        // Documento A (tenant A)
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$this->tenantA->id]);
        $this->docA = Document::create([
            'tenant_id' => $this->tenantA->id,
            'document_type' => 'invoice',
            'status' => 'draft',
            'client_party_id' => $this->clientA->id,
            'series' => 'A',
            'currency' => 'VES',
            'exchange_rate' => 550,
            'subtotal' => 1000,
            'tax_total' => 0,
            'total' => 1000,
        ]);

        // Documento B (tenant B)
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$this->tenantB->id]);
        $this->docB = Document::create([
            'tenant_id' => $this->tenantB->id,
            'document_type' => 'invoice',
            'status' => 'draft',
            'client_party_id' => $this->clientB->id,
            'series' => 'A',
            'currency' => 'VES',
            'exchange_rate' => 550,
            'subtotal' => 2000,
            'tax_total' => 0,
            'total' => 2000,
        ]);
    }

    public function test_tenant_a_no_ve_documentos_de_tenant_b(): void
    {
        // Establecer tenant A
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$this->tenantA->id]);

        // Consultar documentos (sin TenantScope, para probar RLS puro)
        $documents = Document::withoutGlobalScopes()->get();

        $this->assertCount(1, $documents);
        $this->assertEquals($this->docA->id, $documents->first()->id);
        $this->assertEquals($this->tenantA->id, $documents->first()->tenant_id);
    }

    public function test_tenant_b_no_ve_documentos_de_tenant_a(): void
    {
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$this->tenantB->id]);

        $documents = Document::withoutGlobalScopes()->get();

        $this->assertCount(1, $documents);
        $this->assertEquals($this->docB->id, $documents->first()->id);
        $this->assertEquals($this->tenantB->id, $documents->first()->tenant_id);
    }

    public function test_sin_tenant_no_ve_ningun_documento(): void
    {
        DB::statement("SELECT set_config('app.current_tenant_id', '', false)");

        $documents = Document::withoutGlobalScopes()->get();

        $this->assertCount(0, $documents);
    }

    public function test_tenant_a_no_puede_ver_documento_de_tenant_b_por_id(): void
    {
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$this->tenantA->id]);

        $document = Document::withoutGlobalScopes()->find($this->docB->id);

        $this->assertNull($document);
    }

    public function test_tenant_a_no_puede_insertar_documento_de_tenant_b(): void
    {
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$this->tenantA->id]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Document::create([
            'tenant_id' => $this->tenantB->id,
            'document_type' => 'invoice',
            'status' => 'draft',
            'client_party_id' => $this->clientB->id,
            'series' => 'A',
            'currency' => 'VES',
            'exchange_rate' => 550,
            'subtotal' => 3000,
            'tax_total' => 0,
            'total' => 3000,
        ]);
    }
}
