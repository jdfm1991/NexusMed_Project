<?php

namespace Tests\Helpers;

use Illuminate\Support\Facades\DB;

trait RlsTestHelper
{
    protected function enableRlsForAllTables(): void
    {
        $tables = [
            'identity.role_assignments',
            'parties.party_roles',
            'parties.professional_specialties',
            'catalog.categories',
            'catalog.units',
            'catalog.services',
            'catalog.products',
            'catalog.distribution_rules',
            'billing.documents',
            'billing.document_lines',
            'billing.fiscal_snapshots',
            'billing.print_responses',
            'billing.numbering_sequences',
            'finance.cash_registers',
            'finance.cash_sessions',
            'finance.cash_movements',
            'finance.cash_audits',
            'finance.receivables',
            'finance.receivable_payments',
            'finance.payables',
            'finance.payable_payments',
            'payroll.fees',
            'payroll.settlements',
            'payroll.settlement_items',
            'inventory.stock_items',
            'inventory.stock_movements',
            'inventory.purchases',
            'inventory.purchase_items',
            'clinical.admissions',
            'clinical.admission_charges',
            'clinical.admission_diagnoses',
        ];

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
        }
    }
}