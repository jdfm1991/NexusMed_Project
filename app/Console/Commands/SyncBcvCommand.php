<?php

namespace App\Console\Commands;

use App\Services\Catalog\BcvScrapingService;
use Illuminate\Console\Command;

class SyncBcvCommand extends Command
{
    protected $signature = 'nexusmed:sync-bcv';

    protected $description = 'Sincroniza la tasa del BCV y la guarda en la base de datos';

    public function handle(BcvScrapingService $scraper): int
    {
        $this->info('Scrapeando tasa del BCV...');

        $rate = $scraper->scrapeAndStore();

        if ($rate === null) {
            $this->error('No se pudo obtener la tasa del BCV.');
            return self::FAILURE;
        }

        $this->info("Tasa guardada: {$rate->rate} Bs/USD para {$rate->value_date}");

        return self::SUCCESS;
    }
}