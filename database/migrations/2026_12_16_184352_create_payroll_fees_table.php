<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll.fees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('document_id'); // referencia lógica a billing.documents
            $table->uuid('document_line_id'); // referencia lógica a billing.document_lines
            $table->uuid('professional_party_id'); // referencia lógica a parties.parties
            $table->string('component_type', 50);
            $table->decimal('percentage', 5, 2)->default(0);
            $table->decimal('amount_ves', 14, 2)->default(0);
            $table->decimal('amount_usd', 12, 2)->default(0);
            $table->decimal('exchange_rate', 18, 8)->default(0);
            $table->string('status', 20)->default('pending'); // pending | settled | paid
            $table->timestampsTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'professional_party_id']);
            $table->index(['tenant_id', 'status']);
            $table->index('document_id');
            $table->index('document_line_id');
        });

        DB::statement("
            ALTER TABLE payroll.fees
            ADD CONSTRAINT fees_status_check
            CHECK (status IN ('pending', 'settled', 'paid'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll.fees');
    }
};