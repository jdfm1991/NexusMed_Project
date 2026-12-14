<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.role_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('role_id');
            $table->uuid('tenant_id')->nullable();
            $table->string('scope', 20);
            $table->uuid('assigned_by')->nullable();
            $table->timestampTz('assigned_at')->useCurrent();
            $table->timestampTz('revoked_at')->nullable();

            $table->foreign('user_id')->references('id')->on('identity.users')->onDelete('cascade');
            $table->foreign('role_id')->references('id')->on('identity.roles')->onDelete('cascade');

            $table->unique(['user_id', 'role_id', 'tenant_id', 'scope'], 'role_assignments_unique');
            $table->index('user_id');
            $table->index('tenant_id');
            $table->index('role_id');
            $table->index('revoked_at');
        });

        // CHECK constraint con SQL nativo (PostgreSQL)
        DB::statement("
            ALTER TABLE identity.role_assignments
            ADD CONSTRAINT role_assignments_scope_tenant_check
            CHECK (
                (scope = 'tenant' AND tenant_id IS NOT NULL)
                OR (scope IN ('platform', 'group') AND tenant_id IS NULL)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.role_assignments');
    }
};