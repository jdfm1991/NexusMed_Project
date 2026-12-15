<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing.documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('document_type', 20); // invoice | credit_note | debit_note
            $table->string('status', 30)->default('draft'); // draft | ready | sent | issued | voided | contingency
            $table->uuid('client_party_id');
            $table->string('series', 20)->nullable();
            $table->string('number', 50)->nullable();
            $table->string('control_number', 50)->nullable();
            $table->timestampTz('issue_date')->nullable();
            $table->string('currency', 3)->default('VES');
            $table->decimal('exchange_rate', 18, 8)->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('tax_total', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->uuid('related_document_id')->nullable();
            $table->text('void_reason')->nullable();
            $table->jsonb('metadata')->default('{}');
            $table->timestampsTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'document_type']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'client_party_id']);
            $table->index('issue_date');
            $table->index('related_document_id');
        });

        DB::statement("
            ALTER TABLE billing.documents
            ADD CONSTRAINT documents_document_type_check
            CHECK (document_type IN ('invoice', 'credit_note', 'debit_note'))
        ");

        DB::statement("
            ALTER TABLE billing.documents
            ADD CONSTRAINT documents_status_check
            CHECK (status IN ('draft', 'ready', 'sent', 'issued', 'voided', 'contingency'))
        ");

        // Índice único parcial para series + number (solo cuando number no es null)
        DB::statement("
            CREATE UNIQUE INDEX documents_series_number_unique
            ON billing.documents (tenant_id, series, number)
            WHERE number IS NOT NULL
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('billing.documents');
    }
};