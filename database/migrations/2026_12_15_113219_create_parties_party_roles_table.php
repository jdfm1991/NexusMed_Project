<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parties.party_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('party_id');
            $table->uuid('tenant_id');
            $table->string('role', 30); // patient | fiscal_client | insurer | company | professional | supplier
            $table->boolean('is_active')->default(true);
            $table->jsonb('metadata')->default('{}');
            $table->timestampsTz();

            // FK física dentro del mismo esquema (L-09: referencias entre esquemas son lógicas)
            $table->foreign('party_id')->references('id')->on('parties.parties')->onDelete('cascade');

            $table->unique(['party_id', 'tenant_id', 'role'], 'party_roles_unique');
            $table->index('tenant_id');
            $table->index('role');
            $table->index(['tenant_id', 'role']);
        });

        DB::statement("
            ALTER TABLE parties.party_roles
            ADD CONSTRAINT party_roles_role_check
            CHECK (role IN ('patient', 'fiscal_client', 'insurer', 'company', 'professional', 'supplier'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('parties.party_roles');
    }
};