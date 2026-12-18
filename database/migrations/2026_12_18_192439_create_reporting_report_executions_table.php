<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reporting.report_executions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('report_code', 100);
            $table->jsonb('parameters')->default('{}');
            $table->uuid('executed_by');
            $table->timestampsTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'report_code', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting.report_executions');
    }
};