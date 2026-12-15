<?php

namespace App\Console\Commands;

use Database\Seeders\ProfessionalSeeder;
use Illuminate\Console\Command;

class SeedProfessionalsCommand extends Command
{
    protected $signature = 'nexusmed:seed-professionals {tenant_id? : ID del tenant (opcional)}';

    protected $description = 'Siembra profesionales de ejemplo con sus especialidades para un tenant';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant_id');

        $this->call('db:seed', [
            '--class' => ProfessionalSeeder::class,
        ]);

        return self::SUCCESS;
    }
}
