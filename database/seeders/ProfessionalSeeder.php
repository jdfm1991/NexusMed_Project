<?php

namespace Database\Seeders;

use App\Models\Identity\Tenant;
use App\Models\Parties\Party;
use App\Models\Parties\PartyRole;
use App\Models\Parties\ProfessionalSpecialty;
use App\Models\Parties\Specialty;
use Illuminate\Database\Seeder;

class ProfessionalSeeder extends Seeder
{
    public function run(?string $tenantId = null): void
    {
        $tenant = $tenantId
            ? Tenant::find($tenantId)
            : Tenant::where('is_active', true)->first();

        if (! $tenant) {
            $this->command->error('No hay tenant activo. Crea un tenant primero.');
            return;
        }

        $this->command->info("Sembrando profesionales para tenant: {$tenant->name}");

        // Buscar especialidades existentes (sin TenantScope, son globales)
        $radiologia = Specialty::where('name', 'Radiología')->first();
        $tecnicoImagen = Specialty::where('name', 'Técnico en Imagenología')->first();
        $cardiologia = Specialty::where('name', 'Cardiología')->first();

        // Profesional 1: Especialista en Radiología
        $party1 = Party::withoutGlobalScopes()->firstOrCreate(
            ['tax_id' => 'V11111111', 'type' => 'person'],
            [
                'name' => 'Dr. Carlos Rodríguez',
                'tax_id_type' => 'cedula',
                'email' => 'carlos.rodriguez@clinica.test',
                'phone' => '0412-1111111',
                'is_active' => true,
            ]
        );

        $role1 = PartyRole::withoutGlobalScopes()->firstOrCreate(
            ['party_id' => $party1->id, 'tenant_id' => $tenant->id, 'role' => 'professional'],
            ['is_active' => true]
        );

        if ($radiologia) {
            ProfessionalSpecialty::withoutGlobalScopes()->firstOrCreate(
                ['party_role_id' => $role1->id, 'specialty_id' => $radiologia->id, 'tenant_id' => $tenant->id]
            );
        }

        // Profesional 2: Técnico en Imagenología
        $party2 = Party::withoutGlobalScopes()->firstOrCreate(
            ['tax_id' => 'V22222222', 'type' => 'person'],
            [
                'name' => 'Téc. María González',
                'tax_id_type' => 'cedula',
                'email' => 'maria.gonzalez@clinica.test',
                'phone' => '0412-2222222',
                'is_active' => true,
            ]
        );

        $role2 = PartyRole::withoutGlobalScopes()->firstOrCreate(
            ['party_id' => $party2->id, 'tenant_id' => $tenant->id, 'role' => 'professional'],
            ['is_active' => true]
        );

        if ($tecnicoImagen) {
            ProfessionalSpecialty::withoutGlobalScopes()->firstOrCreate(
                ['party_role_id' => $role2->id, 'specialty_id' => $tecnicoImagen->id, 'tenant_id' => $tenant->id]
            );
        }

        // Profesional 3: Cardiólogo
        $party3 = Party::withoutGlobalScopes()->firstOrCreate(
            ['tax_id' => 'V33333333', 'type' => 'person'],
            [
                'name' => 'Dra. Ana Martínez',
                'tax_id_type' => 'cedula',
                'email' => 'ana.martinez@clinica.test',
                'phone' => '0412-3333333',
                'is_active' => true,
            ]
        );

        $role3 = PartyRole::withoutGlobalScopes()->firstOrCreate(
            ['party_id' => $party3->id, 'tenant_id' => $tenant->id, 'role' => 'professional'],
            ['is_active' => true]
        );

        if ($cardiologia) {
            ProfessionalSpecialty::withoutGlobalScopes()->firstOrCreate(
                ['party_role_id' => $role3->id, 'specialty_id' => $cardiologia->id, 'tenant_id' => $tenant->id]
            );
        }

        $this->command->info('Profesionales sembrados: 3');
        $this->command->info('  - Dr. Carlos Rodríguez (Radiología)');
        $this->command->info('  - Téc. María González (Técnico en Imagenología)');
        $this->command->info('  - Dra. Ana Martínez (Cardiología)');
    }
}