<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog.services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('code', 50);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->uuid('category_id')->nullable();
            $table->uuid('unit_id')->nullable();
            $table->decimal('price_usd', 12, 2)->default(0);
            $table->string('tax_classification', 20)->default('exempt'); // exempt | taxed | exonerated
            $table->string('concept_type', 30)->default('medical_service'); // medical_service | administrative_fee | lease
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'code']);
            $table->index(['tenant_id', 'is_active']);
            $table->index('category_id');
        });

        DB::statement("
            ALTER TABLE catalog.services
            ADD CONSTRAINT services_tax_classification_check
            CHECK (tax_classification IN ('exempt', 'taxed', 'exonerated'))
        ");

        DB::statement("
            ALTER TABLE catalog.services
            ADD CONSTRAINT services_concept_type_check
            CHECK (concept_type IN ('medical_service', 'administrative_fee', 'lease'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog.services');
    }
};