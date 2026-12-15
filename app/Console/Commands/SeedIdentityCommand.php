<?php

namespace App\Console\Commands;

use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleAssignmentSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;

class SeedIdentityCommand extends Command
{
    protected $signature = 'nexusmed:seed-identity';

    protected $description = 'Siembra permisos, roles y asignaciones base en identity.*';

    public function handle(): int
    {
        $this->info('Sembrando permisos...');
        $this->call('db:seed', ['--class' => PermissionSeeder::class]);

        $this->info('Sembrando roles...');
        $this->call('db:seed', ['--class' => RoleSeeder::class]);

        $this->info('Sembrando asignaciones de roles...');
        $this->call('db:seed', ['--class' => RoleAssignmentSeeder::class]);

        $this->info('Identity sembrado correctamente.');

        return self::SUCCESS;
    }
}