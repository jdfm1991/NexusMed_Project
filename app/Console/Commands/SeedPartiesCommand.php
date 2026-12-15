<?php

namespace App\Console\Commands;

use Database\Seeders\SpecialtySeeder;
use Illuminate\Console\Command;

class SeedPartiesCommand extends Command
{
    protected $signature = 'nexusmed:seed-parties';

    protected $description = 'Siembra las especialidades médicas base en parties.specialties';

    public function handle(): int
    {
        $this->info('Sembrando especialidades base...');

        $this->call('db:seed', [
            '--class' => SpecialtySeeder::class,
        ]);

        $this->info('Especialidades sembradas correctamente.');

        return self::SUCCESS;
    }
}