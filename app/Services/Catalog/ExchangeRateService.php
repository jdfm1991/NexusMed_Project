<?php

namespace App\Services\Catalog;

use App\Models\Catalog\CurrencyRate;
use Illuminate\Support\Facades\Cache;

final class ExchangeRateService
{
    private const CACHE_TTL_SECONDS = 300; // 5 minutos

    /**
     * Resuelve la tasa vigente para una moneda y fecha.
     * Prioridad: manual explícita > BCV del día > última BCV almacenada.
     */
    public function resolve(string $currency = 'USD', ?string $date = null, ?float $manualRate = null): float
    {
        // 1. Tasa manual por excepción (no se cachea porque es específica)
        if ($manualRate !== null && $manualRate > 0) {
            return $manualRate;
        }

        $date = $date ?? now()->toDateString();
        $cacheKey = "exchange_rate:{$currency}:{$date}";

        // 2. Intentar desde caché
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            return (float) $cached;
        }

        // 3. Tasa BCV del día solicitado
        $rate = CurrencyRate::withoutGlobalScopes()
            ->where('currency_code', $currency)
            ->where('value_date', $date)
            ->where('is_active', true)
            ->orderBy('source', 'asc')
            ->first();

        if ($rate) {
            Cache::put($cacheKey, $rate->rate, self::CACHE_TTL_SECONDS);
            return (float) $rate->rate;
        }

        // 4. Última tasa BCV almacenada (fallback)
        $lastRate = CurrencyRate::withoutGlobalScopes()
            ->where('currency_code', $currency)
            ->where('source', 'bcv')
            ->where('is_active', true)
            ->orderBy('value_date', 'desc')
            ->first();

        if ($lastRate) {
            Cache::put($cacheKey, $lastRate->rate, self::CACHE_TTL_SECONDS);
            return (float) $lastRate->rate;
        }

        throw new \RuntimeException("No hay tasa de cambio disponible para {$currency}.");
    }
}