<?php

namespace Database\Seeders;

use App\Models\Identity\Role;
use App\Models\Identity\RoleAssignment;
use App\Models\Identity\User;
use Illuminate\Database\Seeder;

class RoleAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        // Asignar Super-admin al usuario con is_super_admin = true
        $superAdmin = User::where('is_super_admin', true)->first();
        $superAdminRole = Role::where('name', 'Super-admin')->first();

        if ($superAdmin && $superAdminRole) {
            RoleAssignment::firstOrCreate(
                [
                    'user_id' => $superAdmin->id,
                    'role_id' => $superAdminRole->id,
                    'tenant_id' => null,
                    'scope' => 'platform',
                ],
                [
                    'assigned_at' => now(),
                ]
            );
        }

        $this->command->info('Asignaciones de roles base creadas.');
    }
}