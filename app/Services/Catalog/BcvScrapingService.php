<?php

namespace App\Services\Catalog;

use App\Models\Catalog\CurrencyRate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

final class BcvScrapingService
{
    private const BCV_URL = 'https://www.bcv.org.ve/';
    private const TIMEOUT_SECONDS = 30;
    private const MAX_RETRIES = 3;

    public function scrapeAndStore(): ?CurrencyRate
    {
        $rate = $this->scrape();

        if ($rate === null) {
            Log::warning('No se pudo obtener la tasa del BCV.');
            return null;
        }

        $valueDate = $rate['value_date'] ?? now()->toDateString();

        $existing = CurrencyRate::withoutGlobalScopes()
            ->where('currency_code', 'USD')
            ->where('value_date', $valueDate)
            ->where('source', 'bcv')
            ->first();

        if ($existing) {
            Log::info("La tasa del BCV para {$valueDate} ya existe. Saltando.");
            return $existing;
        }

        return CurrencyRate::create([
            'currency_code' => 'USD',
            'rate' => $rate['rate'],
            'value_date' => $valueDate,
            'source' => 'bcv',
            'raw_data' => $rate['raw_data'] ?? null,
            'scraped_at' => now(),
            'is_active' => true,
        ]);
    }

    public function scrape(): ?array
    {
        $attempts = 0;

        while ($attempts < self::MAX_RETRIES) {
            $attempts++;

            try {
                $response = Http::timeout(self::TIMEOUT_SECONDS)
                    ->withOptions(['verify' => false])
                    ->get(self::BCV_URL);

                if (! $response->successful()) {
                    Log::warning("BCV respondió con status {$response->status()}. Intento {$attempts}.");
                    continue;
                }

                $rawData = $response->body();
                $crawler = new Crawler($rawData);
                $dato = $crawler->filter('#dolar')->text();

                if (preg_match('/USD\s+([0-9]+[.,][0-9]+)/', $dato, $matches)) {
                    $valor = str_replace(',', '.', $matches[1]);
                    $rate = (float) $valor;

                    if ($rate <= 0) {
                        Log::warning("Tasa extraída inválida: {$rate}");
                        continue;
                    }

                    return [
                        'rate' => $rate,
                        'value_date' => now()->toDateString(),
                        'raw_data' => $dato,
                    ];
                }

                Log::warning("No se pudo extraer la tasa del HTML. Texto: {$dato}");
            } catch (\Throwable $e) {
                Log::error("Error scraping BCV (intento {$attempts}): {$e->getMessage()}");
            }

            if ($attempts < self::MAX_RETRIES) {
                sleep($attempts * 2);
            }
        }

        return null;
    }
}