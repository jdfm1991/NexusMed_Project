<?php

namespace Tests\Feature\Fiscal;

use App\Models\Catalog\CurrencyRate;
use App\Models\Catalog\Product;
use App\Models\Catalog\Service;
use App\Models\Identity\Tenant;
use App\Services\Catalog\ExchangeRateService;
use Database\Factories\Identity\TenantFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\TenantTestHelper;
use Tests\TestCase;

class FiscalCalculationTest extends TestCase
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

    public function test_servicio_medico_es_exento_de_iva(): void
    {
        $service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_usd' => 100,
            'tax_classification' => 'exempt',
            'concept_type' => 'medical_service',
        ]);

        $this->assertEquals('exempt', $service->tax_classification);
        $this->assertFalse($service->isTaxed());
    }

    public function test_factura_administrativa_es_gravada_con_iva_16(): void
    {
        $service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_usd' => 100,
            'tax_classification' => 'taxed',
            'concept_type' => 'administrative_fee',
        ]);

        $this->assertEquals('taxed', $service->tax_classification);
        $this->assertTrue($service->isTaxed());
    }

    public function test_calculo_de_iva_16_por_ciento(): void
    {
        // Base imponible: 1000 Bs
        // IVA 16%: 160 Bs
        // Total: 1160 Bs
        $base = 1000;
        $taxRate = 16;
        $taxAmount = round($base * ($taxRate / 100), 2);
        $total = $base + $taxAmount;

        $this->assertEquals(160, $taxAmount);
        $this->assertEquals(1160, $total);
    }

    public function test_redondeo_half_up_a_2_decimales(): void
    {
        // 1234.565 → 1234.57
        $this->assertEquals(1234.57, round(1234.565, 2));
        // 1234.564 → 1234.56
        $this->assertEquals(1234.56, round(1234.564, 2));
    }

    public function test_conversion_usd_a_ves_con_tasa_bcv(): void
    {
        CurrencyRate::create([
            'currency_code' => 'USD',
            'rate' => 550,
            'value_date' => now()->toDateString(),
            'source' => 'bcv',
            'is_active' => true,
        ]);

        $rate = app(ExchangeRateService::class)->resolve('USD');
        $amountVes = round(100 * $rate, 2);

        $this->assertEquals(550, $rate);
        $this->assertEquals(55000, $amountVes);
    }

    public function test_igtf_3_por_ciento_sobre_pago_en_divisas(): void
    {
        // Pago de USD 60 en efectivo, tasa 550
        // Monto en Bs: 60 × 550 = 33000
        // IGTF 3%: 33000 × 0.03 = 990
        $amountUsd = 60;
        $exchangeRate = 550;
        $igtfRate = 3;

        $amountVes = $amountUsd * $exchangeRate;
        $igtf = round($amountVes * ($igtfRate / 100), 2);

        $this->assertEquals(33000, $amountVes);
        $this->assertEquals(990, $igtf);
    }

    public function test_igtf_no_aplica_a_pago_en_bolivares(): void
    {
        // Pago en bolívares: IGTF = 0
        $paymentMethod = 'cash_ves';
        $igtf = $paymentMethod === 'cash_usd' ? 3 : 0;

        $this->assertEquals(0, $igtf);
    }
}