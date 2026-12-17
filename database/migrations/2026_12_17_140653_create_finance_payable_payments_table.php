<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance.payable_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('payable_id');
            $table->uuid('cash_movement_id')->nullable();
            $table->decimal('amount', 14, 2);
            $table->decimal('exchange_rate', 18, 8);
            $table->timestampsTz();

            $table->foreign('payable_id')->references('id')->on('finance.payables')->onDelete('cascade');
            $table->index('tenant_id');
            $table->index('payable_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance.payable_payments');
    }
};