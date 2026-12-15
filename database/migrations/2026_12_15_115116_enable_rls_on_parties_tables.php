<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // RLS en party_roles
        DB::statement('ALTER TABLE parties.party_roles ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE parties.party_roles FORCE ROW LEVEL SECURITY');
        DB::statement("
            CREATE POLICY tenant_isolation ON parties.party_roles
            USING (
                tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
            )
            WITH CHECK (
                tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
            )
        ");

        // RLS en professional_specialties
        DB::statement('ALTER TABLE parties.professional_specialties ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE parties.professional_specialties FORCE ROW LEVEL SECURITY');
        DB::statement("
            CREATE POLICY tenant_isolation ON parties.professional_specialties
            USING (
                tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
            )
            WITH CHECK (
                tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
            )
        ");
    }

    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON parties.party_roles');
        DB::statement('ALTER TABLE parties.party_roles DISABLE ROW LEVEL SECURITY');

        DB::statement('DROP POLICY IF EXISTS tenant_isolation ON parties.professional_specialties');
        DB::statement('ALTER TABLE parties.professional_specialties DISABLE ROW LEVEL SECURITY');
    }
};