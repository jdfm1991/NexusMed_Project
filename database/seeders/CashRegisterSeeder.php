<?php

namespace Database\Seeders;

use App\Models\Finance\CashRegister;
use App\Models\Identity\Tenant;
use Illuminate\Database\Seeder;

class CashRegisterSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = Tenant::where('is_active', true)->get();

        foreach ($tenants as $tenant) {
            CashRegister::withoutGlobalScopes()->firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'name' => 'Caja Principal',
                ],
                [
                    'is_active' => true,
                ]
            );
        }

        $this->command->info('Cajas registradoras creadas para ' . $tenants->count() . ' tenants.');
    }
}