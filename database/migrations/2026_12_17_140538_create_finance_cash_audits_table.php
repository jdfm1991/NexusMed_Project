<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance.cash_audits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('cash_session_id')->unique();
            $table->uuid('audited_by');
            $table->jsonb('audit_data');
            $table->decimal('difference_total', 14, 2)->default(0);
            $table->timestampsTz();

            $table->foreign('cash_session_id')->references('id')->on('finance.cash_sessions')->onDelete('cascade');
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance.cash_audits');
    }
};