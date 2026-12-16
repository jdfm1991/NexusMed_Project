<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll.settlement_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('settlement_id');
            $table->uuid('fee_id');
            $table->timestampsTz();

            $table->foreign('settlement_id')->references('id')->on('payroll.settlements')->onDelete('cascade');
            $table->foreign('fee_id')->references('id')->on('payroll.fees')->onDelete('restrict');

            $table->unique(['settlement_id', 'fee_id'], 'settlement_items_unique');
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll.settlement_items');
    }
};