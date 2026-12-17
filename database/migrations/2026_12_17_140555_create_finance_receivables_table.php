<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance.receivables', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('source_type', 20); // patient | insurer | cashea | company
            $table->uuid('source_party_id')->nullable();
            $table->uuid('document_id')->nullable();
            $table->decimal('original_amount', 14, 2);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->decimal('balance', 14, 2);
            $table->string('status', 20)->default('pending'); // pending | partial | paid | negotiation | uncollectible
            $table->date('due_date')->nullable();
            $table->timestampsTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'source_type', 'status']);
            $table->index(['tenant_id', 'due_date', 'status']);
            $table->index('document_id');
            $table->index('source_party_id');
        });

        DB::statement("
            ALTER TABLE finance.receivables
            ADD CONSTRAINT receivables_source_type_check
            CHECK (source_type IN ('patient', 'insurer', 'cashea', 'company'))
        ");

        DB::statement("
            ALTER TABLE finance.receivables
            ADD CONSTRAINT receivables_status_check
            CHECK (status IN ('pending', 'partial', 'paid', 'negotiation', 'uncollectible'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('finance.receivables');
    }
};