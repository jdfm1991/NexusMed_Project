<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance.payables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('destination_type', 20); // professional | supplier | cashea | other
            $table->uuid('destination_party_id')->nullable();
            $table->uuid('source_document_id')->nullable();
            $table->decimal('amount', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('balance', 14, 2);
            $table->string('status', 20)->default('pending'); // pending | partial | paid
            $table->timestampsTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'destination_type', 'status']);
            $table->index('destination_party_id');
            $table->index('source_document_id');
        });

        DB::statement("
            ALTER TABLE finance.payables
            ADD CONSTRAINT payables_destination_type_check
            CHECK (destination_type IN ('professional', 'supplier', 'cashea', 'other'))
        ");

        DB::statement("
            ALTER TABLE finance.payables
            ADD CONSTRAINT payables_status_check
            CHECK (status IN ('pending', 'partial', 'paid'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('finance.payables');
    }
};