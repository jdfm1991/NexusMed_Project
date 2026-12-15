<?php

namespace Database\Seeders;

use App\Models\Catalog\Category;
use App\Models\Catalog\DistributionRule;
use App\Models\Catalog\Product;
use App\Models\Catalog\Service;
use App\Models\Catalog\Unit;
use App\Models\Identity\Tenant;
use Illuminate\Database\Seeder;

class CatalogBaseSeeder extends Seeder
{
    public function run(?string $tenantId = null): void
    {
        // Si no se pasa tenant, usar el primero activo
        $tenant = $tenantId
            ? Tenant::find($tenantId)
            : Tenant::where('is_active', true)->first();

        if (! $tenant) {
            $this->command->error('No hay tenant activo. Crea un tenant primero.');
            return;
        }

        $this->command->info("Sembrando catálogo para tenant: {$tenant->name}");

        // 1. Categorías
        $categories = [
            'Consulta',
            'Procedimiento',
            'Estudio',
            'Insumo',
        ];

        $categoryModels = [];
        foreach ($categories as $name) {
            $categoryModels[$name] = Category::withoutGlobalScopes()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $name],
                ['is_active' => true]
            );
        }

        // 2. Unidades
        $units = [
            ['name' => 'Unidad', 'abbreviation' => 'UND'],
            ['name' => 'Sesión', 'abbreviation' => 'SES'],
            ['name' => 'Caja', 'abbreviation' => 'CAJ'],
            ['name' => 'Hora', 'abbreviation' => 'HRS'],
            ['name' => 'Mes', 'abbreviation' => 'MES'],
        ];

        $unitModels = [];
        foreach ($units as $unit) {
            $unitModels[$unit['name']] = Unit::withoutGlobalScopes()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $unit['name']],
                ['abbreviation' => $unit['abbreviation']]
            );
        }

        // 3. Servicios de ejemplo
        $services = [
            [
                'code' => 'CON-GEN',
                'name' => 'Consulta General',
                'category' => 'Consulta',
                'unit' => 'Sesión',
                'price_usd' => 30.00,
                'tax_classification' => 'exempt',
                'concept_type' => 'medical_service',
            ],
            [
                'code' => 'TOM-CRA',
                'name' => 'Tomografía de Cráneo',
                'category' => 'Estudio',
                'unit' => 'Unidad',
                'price_usd' => 100.00,
                'tax_classification' => 'exempt',
                'concept_type' => 'medical_service',
            ],
            [
                'code' => 'CIR-APN',
                'name' => 'Cirugía de Apendicitis',
                'category' => 'Procedimiento',
                'unit' => 'Sesión',
                'price_usd' => 800.00,
                'tax_classification' => 'exempt',
                'concept_type' => 'medical_service',
            ],
            [
                'code' => 'ADM-HON',
                'name' => 'Factura Administrativa por Honorarios',
                'category' => 'Consulta',
                'unit' => 'Unidad',
                'price_usd' => 0.00, // El precio se calcula como % del honorario
                'tax_classification' => 'taxed',
                'concept_type' => 'administrative_fee',
            ],
            [
                'code' => 'ARR-CON',
                'name' => 'Arrendamiento de Consultorio',
                'category' => 'Consulta',
                'unit' => 'Mes',
                'price_usd' => 200.00,
                'tax_classification' => 'taxed',
                'concept_type' => 'lease',
            ],
        ];

        $serviceModels = [];
        foreach ($services as $service) {
            $serviceModels[$service['code']] = Service::withoutGlobalScopes()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'code' => $service['code']],
                [
                    'name' => $service['name'],
                    'category_id' => $categoryModels[$service['category']]->id,
                    'unit_id' => $unitModels[$service['unit']]->id,
                    'price_usd' => $service['price_usd'],
                    'tax_classification' => $service['tax_classification'],
                    'concept_type' => $service['concept_type'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Productos de ejemplo
        $products = [
            [
                'code' => 'GUA-EST',
                'name' => 'Guantes Estériles',
                'category' => 'Insumo',
                'unit' => 'Caja',
                'price_usd' => 15.00,
                'tax_classification' => 'exempt',
                'stock_tracked' => true,
            ],
            [
                'code' => 'JER-5ML',
                'name' => 'Jeringa 5ml',
                'category' => 'Insumo',
                'unit' => 'Unidad',
                'price_usd' => 2.50,
                'tax_classification' => 'exempt',
                'stock_tracked' => true,
            ],
        ];

        foreach ($products as $product) {
            Product::withoutGlobalScopes()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'code' => $product['code']],
                [
                    'name' => $product['name'],
                    'category_id' => $categoryModels[$product['category']]->id,
                    'unit_id' => $unitModels[$product['unit']]->id,
                    'price_usd' => $product['price_usd'],
                    'tax_classification' => $product['tax_classification'],
                    'stock_tracked' => $product['stock_tracked'],
                    'is_active' => true,
                ]
            );
        }

        // 5. Reglas de Distribución para Tomografía
        $tomografia = $serviceModels['TOM-CRA'];

        // Buscar especialidades existentes (sin TenantScope, son globales)
        $radiologia = \App\Models\Parties\Specialty::where('name', 'Radiología')->first();
        $tecnicoImagen = \App\Models\Parties\Specialty::where('name', 'Técnico en Imagenología')->first();

        if (! $radiologia || ! $tecnicoImagen) {
            $this->command->warn('No se encontraron las especialidades Radiología o Técnico en Imagenología. Las reglas de distribución se crearán sin specialty_id.');
        }

        $rules = [
            [
                'component_type' => 'specialist',
                'percentage' => 25.00,
                'specialty_id' => $radiologia?->id,
            ],
            [
                'component_type' => 'technician',
                'percentage' => 10.00,
                'specialty_id' => $tecnicoImagen?->id,
            ],
        ];

        foreach ($rules as $rule) {
            DistributionRule::withoutGlobalScopes()->firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'service_id' => $tomografia->id,
                    'component_type' => $rule['component_type'],
                ],
                [
                    'specialty_id' => $rule['specialty_id'],
                    'percentage' => $rule['percentage'],
                    'is_active' => true,
                ]
            );
        }

        $this->command->info('Catálogo base sembrado correctamente.');
        $this->command->info('  - Categorías: ' . count($categories));
        $this->command->info('  - Unidades: ' . count($units));
        $this->command->info('  - Servicios: ' . count($services));
        $this->command->info('  - Productos: ' . count($products));
        $this->command->info('  - Reglas de distribución: ' . count($rules));
    }
}
