<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing.fiscal_snapshots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('document_id')->unique();
            $table->jsonb('issuer_data');
            $table->jsonb('client_data');
            $table->decimal('exchange_rate', 18, 8);
            $table->jsonb('tax_data');
            $table->jsonb('mock_response')->nullable();
            $table->timestampsTz();

            $table->foreign('document_id')->references('id')->on('billing.documents')->onDelete('cascade');
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing.fiscal_snapshots');
    }
};