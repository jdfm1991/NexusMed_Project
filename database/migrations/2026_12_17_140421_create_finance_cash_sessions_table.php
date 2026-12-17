<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance.cash_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('cash_register_id');
            $table->uuid('opened_by');
            $table->uuid('closed_by')->nullable();
            $table->timestampTz('opened_at');
            $table->timestampTz('closed_at')->nullable();
            $table->string('status', 20)->default('open'); // open | closed | audited
            $table->timestampsTz();

            $table->foreign('cash_register_id')->references('id')->on('finance.cash_registers')->onDelete('restrict');
            $table->index('tenant_id');
            $table->index(['tenant_id', 'status']);
            $table->index('cash_register_id');
        });

        DB::statement("
            ALTER TABLE finance.cash_sessions
            ADD CONSTRAINT cash_sessions_status_check
            CHECK (status IN ('open', 'closed', 'audited'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('finance.cash_sessions');
    }
};