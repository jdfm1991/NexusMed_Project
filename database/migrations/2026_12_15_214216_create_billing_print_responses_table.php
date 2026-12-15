<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing.print_responses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('document_id');
            $table->jsonb('request_payload');
            $table->jsonb('response_payload')->nullable();
            $table->string('status', 20)->default('pending'); // pending | success | error | retry
            $table->integer('attempt')->default(1);
            $table->string('idempotency_key', 100)->unique();
            $table->timestampsTz();

            $table->foreign('document_id')->references('id')->on('billing.documents')->onDelete('cascade');
            $table->index('tenant_id');
            $table->index(['document_id', 'attempt']);
        });

        DB::statement("
            ALTER TABLE billing.print_responses
            ADD CONSTRAINT print_responses_status_check
            CHECK (status IN ('pending', 'success', 'error', 'retry'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('billing.print_responses');
    }
};