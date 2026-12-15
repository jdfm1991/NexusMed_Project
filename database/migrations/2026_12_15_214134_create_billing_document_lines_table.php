<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing.document_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('document_id');
            $table->string('line_type', 20); // clinic_income | professional_fee
            $table->uuid('service_id')->nullable();
            $table->uuid('product_id')->nullable();
            $table->uuid('professional_party_id')->nullable();
            $table->string('description', 255);
            $table->decimal('quantity', 12, 4)->default(1);
            $table->decimal('unit_price_usd', 12, 2)->default(0);
            $table->decimal('unit_price_ves', 14, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('line_total', 14, 2)->default(0);
            $table->timestampsTz();

            // FK física dentro del mismo esquema
            $table->foreign('document_id')->references('id')->on('billing.documents')->onDelete('cascade');

            $table->index('tenant_id');
            $table->index('document_id');
            $table->index(['tenant_id', 'line_type']);
            $table->index('professional_party_id');
            $table->index('service_id');
            $table->index('product_id');
        });

        DB::statement("
            ALTER TABLE billing.document_lines
            ADD CONSTRAINT document_lines_line_type_check
            CHECK (line_type IN ('clinic_income', 'professional_fee'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('billing.document_lines');
    }
};