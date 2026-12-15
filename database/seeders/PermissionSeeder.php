<?php

namespace Database\Seeders;

use App\Models\Identity\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Identity
            ['module' => 'identity', 'action' => 'tenant.view', 'code' => 'identity.tenant.view', 'description' => 'Ver clínicas'],
            ['module' => 'identity', 'action' => 'tenant.create', 'code' => 'identity.tenant.create', 'description' => 'Crear clínicas'],
            ['module' => 'identity', 'action' => 'tenant.update', 'code' => 'identity.tenant.update', 'description' => 'Editar clínicas'],
            ['module' => 'identity', 'action' => 'user.view', 'code' => 'identity.user.view', 'description' => 'Ver usuarios'],
            ['module' => 'identity', 'action' => 'user.create', 'code' => 'identity.user.create', 'description' => 'Crear usuarios'],
            ['module' => 'identity', 'action' => 'user.update', 'code' => 'identity.user.update', 'description' => 'Editar usuarios'],
            ['module' => 'identity', 'action' => 'role.view', 'code' => 'identity.role.view', 'description' => 'Ver roles'],
            ['module' => 'identity', 'action' => 'role.create', 'code' => 'identity.role.create', 'description' => 'Crear roles'],
            ['module' => 'identity', 'action' => 'role.update', 'code' => 'identity.role.update', 'description' => 'Editar roles'],
            ['module' => 'identity', 'action' => 'role.assign', 'code' => 'identity.role.assign', 'description' => 'Asignar roles'],

            // Parties
            ['module' => 'parties', 'action' => 'party.view', 'code' => 'parties.party.view', 'description' => 'Ver terceros'],
            ['module' => 'parties', 'action' => 'party.create', 'code' => 'parties.party.create', 'description' => 'Crear terceros'],
            ['module' => 'parties', 'action' => 'party.update', 'code' => 'parties.party.update', 'description' => 'Editar terceros'],
            ['module' => 'parties', 'action' => 'party_role.view', 'code' => 'parties.party_role.view', 'description' => 'Ver roles de terceros'],
            ['module' => 'parties', 'action' => 'party_role.create', 'code' => 'parties.party_role.create', 'description' => 'Crear roles de terceros'],
            ['module' => 'parties', 'action' => 'party_role.update', 'code' => 'parties.party_role.update', 'description' => 'Editar roles de terceros'],

            // Catalog
            ['module' => 'catalog', 'action' => 'service.view', 'code' => 'catalog.service.view', 'description' => 'Ver servicios'],
            ['module' => 'catalog', 'action' => 'service.create', 'code' => 'catalog.service.create', 'description' => 'Crear servicios'],
            ['module' => 'catalog', 'action' => 'service.update', 'code' => 'catalog.service.update', 'description' => 'Editar servicios'],

            // Billing
            ['module' => 'billing', 'action' => 'invoice.view', 'code' => 'billing.invoice.view', 'description' => 'Ver facturas'],
            ['module' => 'billing', 'action' => 'invoice.create', 'code' => 'billing.invoice.create', 'description' => 'Crear facturas'],
            ['module' => 'billing', 'action' => 'invoice.issue', 'code' => 'billing.invoice.issue', 'description' => 'Emitir facturas'],
            ['module' => 'billing', 'action' => 'invoice.void', 'code' => 'billing.invoice.void', 'description' => 'Anular facturas'],

            // Finance
            ['module' => 'finance', 'action' => 'payment.create', 'code' => 'finance.payment.create', 'description' => 'Registrar cobros'],
            ['module' => 'finance', 'action' => 'cash.close', 'code' => 'finance.cash.close', 'description' => 'Cerrar caja'],

            // Payroll
            ['module' => 'payroll', 'action' => 'fee.view', 'code' => 'payroll.fee.view', 'description' => 'Ver honorarios'],
            ['module' => 'payroll', 'action' => 'settlement.create', 'code' => 'payroll.settlement.create', 'description' => 'Liquidar honorarios'],

            // Inventory
            ['module' => 'inventory', 'action' => 'stock.view', 'code' => 'inventory.stock.view', 'description' => 'Ver inventario'],
            ['module' => 'inventory', 'action' => 'stock.adjust', 'code' => 'inventory.stock.adjust', 'description' => 'Ajustar inventario'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['code' => $permission['code']],
                $permission
            );
        }

        $this->command->info('Permisos base creados: ' . count($permissions));
    }
}