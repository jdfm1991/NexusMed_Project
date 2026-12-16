<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll.settlements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('professional_party_id');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('draft'); // draft | confirmed | paid
            $table->timestampsTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'professional_party_id']);
            $table->index(['tenant_id', 'status']);
        });

        DB::statement("
            ALTER TABLE payroll.settlements
            ADD CONSTRAINT settlements_status_check
            CHECK (status IN ('draft', 'confirmed', 'paid'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll.settlements');
    }
};