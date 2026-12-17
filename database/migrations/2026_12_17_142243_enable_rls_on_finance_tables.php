<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'finance.cash_registers',
            'finance.cash_sessions',
            'finance.cash_movements',
            'finance.cash_audits',
            'finance.receivables',
            'finance.receivable_payments',
            'finance.payables',
            'finance.payable_payments',
        ];

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");

            DB::statement("
                CREATE POLICY tenant_isolation ON {$table}
                USING (
                    tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
                )
                WITH CHECK (
                    tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
                )
            ");
        }
    }

    public function down(): void
    {
        $tables = [
            'finance.cash_registers',
            'finance.cash_sessions',
            'finance.cash_movements',
            'finance.cash_audits',
            'finance.receivables',
            'finance.receivable_payments',
            'finance.payables',
            'finance.payable_payments',
        ];

        foreach ($tables as $table) {
            DB::statement("DROP POLICY IF EXISTS tenant_isolation ON {$table}");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }
    }
};