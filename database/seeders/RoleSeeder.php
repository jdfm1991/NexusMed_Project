<?php

namespace Database\Seeders;

use App\Models\Identity\Permission;
use App\Models\Identity\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Super-admin',
                'description' => 'Administrador técnico de NexusMed (acceso total)',
                'is_system' => true,
                'permissions' => [], // Super-admin tiene BYPASSRLS, no necesita permisos
            ],
            [
                'name' => 'Gerente Corporativo',
                'description' => 'Gerente del grupo empresarial (visibilidad total)',
                'is_system' => true,
                'permissions' => [], // Gerente Corporativo tiene permiso total y global (D-15)
            ],
            [
                'name' => 'Admin Clínica',
                'description' => 'Administrador de una clínica',
                'is_system' => false,
                'permissions' => [
                    'identity.tenant.view',
                    'identity.user.view', 'identity.user.create', 'identity.user.update',
                    'identity.role.view', 'identity.role.assign',
                    'parties.party.view', 'parties.party.create', 'parties.party.update',
                    'parties.party_role.view', 'parties.party_role.create', 'parties.party_role.update',
                    'catalog.service.view', 'catalog.service.create', 'catalog.service.update',
                    'billing.invoice.view', 'billing.invoice.create', 'billing.invoice.issue', 'billing.invoice.void',
                    'finance.payment.create', 'finance.cash.close',
                    'payroll.fee.view', 'payroll.settlement.create',
                    'inventory.stock.view', 'inventory.stock.adjust',
                ],
            ],
            [
                'name' => 'Cajero',
                'description' => 'Recepcionista / cajero de clínica',
                'is_system' => false,
                'permissions' => [
                    'parties.party.view', 'parties.party.create',
                    'parties.party_role.view',
                    'catalog.service.view',
                    'billing.invoice.view', 'billing.invoice.create', 'billing.invoice.issue',
                    'finance.payment.create',
                    'inventory.stock.view',
                ],
            ],
            [
                'name' => 'Contador',
                'description' => 'Contador del grupo',
                'is_system' => false,
                'permissions' => [
                    'identity.tenant.view',
                    'billing.invoice.view',
                    'finance.payment.create', 'finance.cash.close',
                    'payroll.fee.view', 'payroll.settlement.create',
                    'inventory.stock.view',
                ],
            ],
        ];

        foreach ($roles as $roleData) {
            $role = Role::firstOrCreate(
                ['name' => $roleData['name']],
                [
                    'description' => $roleData['description'],
                    'is_system' => $roleData['is_system'],
                    'is_active' => true,
                ]
            );

            if (! empty($roleData['permissions'])) {
                $permissionIds = Permission::whereIn('code', $roleData['permissions'])->pluck('id');
                $role->permissions()->sync($permissionIds);
            }
        }

        $this->command->info('Roles base creados: ' . count($roles));
    }
}