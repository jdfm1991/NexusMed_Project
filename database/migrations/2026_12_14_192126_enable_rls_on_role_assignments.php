<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Habilitar RLS
        DB::statement('ALTER TABLE identity.role_assignments ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE identity.role_assignments FORCE ROW LEVEL SECURITY');

        // Política de aislamiento por tenant
        DB::statement("
            CREATE POLICY tenant_isolation ON identity.role_assignments
            USING (
                tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
                OR scope IN ('platform', 'group')
            )
            WITH CHECK (
                tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
                OR scope IN ('platform', 'group')
            )
        ");
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON identity.role_assignments');
        DB::statement('ALTER TABLE identity.role_assignments DISABLE ROW LEVEL SECURITY');
    }
};