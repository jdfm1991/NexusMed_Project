<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical.admission_charges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('admission_id');
            $table->string('charge_type', 20); // service | product | professional_fee
            $table->uuid('service_id')->nullable();
            $table->uuid('product_id')->nullable();
            $table->uuid('professional_party_id')->nullable();
            $table->uuid('distribution_rule_id')->nullable();
            $table->string('description', 255);
            $table->decimal('quantity', 12, 4)->default(1);
            $table->decimal('unit_price_usd', 12, 2)->default(0);
            $table->decimal('unit_price_ves', 14, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->timestampsTz();

            $table->foreign('admission_id')->references('id')->on('clinical.admissions')->onDelete('cascade');
            $table->index('tenant_id');
            $table->index('admission_id');
            $table->index(['tenant_id', 'charge_type']);
        });

        DB::statement("
            ALTER TABLE clinical.admission_charges
            ADD CONSTRAINT admission_charges_type_check
            CHECK (charge_type IN ('service', 'product', 'professional_fee'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical.admission_charges');
    }
};