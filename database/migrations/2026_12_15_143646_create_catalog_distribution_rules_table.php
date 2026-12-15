<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog.distribution_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('service_id'); // referencia lógica a catalog.services
            $table->string('component_type', 50); // specialist | technician | anesthesiologist | instrumentator | etc.
            $table->uuid('specialty_id')->nullable(); // referencia lógica a parties.specialties
            $table->uuid('professional_party_id')->nullable(); // referencia lógica a parties.parties
            $table->decimal('percentage', 5, 2); // 0.00 a 100.00
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'service_id']);
            $table->index('specialty_id');
            $table->index('professional_party_id');
        });

        DB::statement("
            ALTER TABLE catalog.distribution_rules
            ADD CONSTRAINT distribution_rules_percentage_check
            CHECK (percentage > 0 AND percentage <= 100)
        ");

        DB::statement("
            ALTER TABLE catalog.distribution_rules
            ADD CONSTRAINT distribution_rules_target_check
            CHECK (specialty_id IS NOT NULL OR professional_party_id IS NOT NULL)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog.distribution_rules');
    }
};