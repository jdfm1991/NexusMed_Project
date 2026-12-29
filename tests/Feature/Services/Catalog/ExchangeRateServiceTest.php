<?php

namespace Tests\Feature\Services\Catalog;

use App\Models\Catalog\CurrencyRate;
use App\Services\Catalog\ExchangeRateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExchangeRateServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_resuelve_tasa_manual_por_excepcion(): void
    {
        $rate = app(ExchangeRateService::class)->resolve('USD', null, 600);

        $this->assertEquals(600, $rate);
    }

    public function test_resuelve_tasa_bcv_del_dia(): void
    {
        CurrencyRate::create([
            'currency_code' => 'USD',
            'rate' => 550,
            'value_date' => now()->toDateString(),
            'source' => 'bcv',
            'is_active' => true,
        ]);

        $rate = app(ExchangeRateService::class)->resolve('USD');

        $this->assertEquals(550, $rate);
    }

    public function test_resuelve_ultima_tasa_bcv_si_no_hay_del_dia(): void
    {
        CurrencyRate::create([
            'currency_code' => 'USD',
            'rate' => 540,
            'value_date' => now()->subDay()->toDateString(),
            'source' => 'bcv',
            'is_active' => true,
        ]);

        $rate = app(ExchangeRateService::class)->resolve('USD');

        $this->assertEquals(540, $rate);
    }

    public function test_falla_si_no_hay_tasa(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No hay tasa de cambio disponible');

        app(ExchangeRateService::class)->resolve('USD');
    }
}