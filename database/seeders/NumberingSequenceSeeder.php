<?php

namespace Database\Seeders;

use App\Models\Billing\NumberingSequence;
use App\Models\Identity\Tenant;
use Illuminate\Database\Seeder;

class NumberingSequenceSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = Tenant::where('is_active', true)->get();

        foreach ($tenants as $tenant) {
            $sequences = [
                ['document_type' => 'invoice', 'series' => 'A'],
                ['document_type' => 'credit_note', 'series' => 'A'],
                ['document_type' => 'debit_note', 'series' => 'A'],
            ];

            foreach ($sequences as $seq) {
                NumberingSequence::withoutGlobalScopes()->firstOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'document_type' => $seq['document_type'],
                        'series' => $seq['series'],
                    ],
                    [
                        'next_number' => 1,
                        'control_prefix' => '00-',
                        'is_active' => true,
                    ]
                );
            }
        }

        $this->command->info('Secuencias de numeración creadas para ' . $tenants->count() . ' tenants.');
    }
}