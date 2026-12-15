<?php

namespace App\Console\Commands;

use Database\Seeders\CatalogBaseSeeder;
use Illuminate\Console\Command;

class SeedCatalogCommand extends Command
{
    protected $signature = 'nexusmed:seed-catalog {tenant_id? : ID del tenant (opcional)}';

    protected $description = 'Siembra el catálogo base para un tenant';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant_id');

        $this->call('db:seed', [
            '--class' => CatalogBaseSeeder::class,
        ]);

        return self::SUCCESS;
    }
}