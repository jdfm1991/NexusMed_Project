<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance.receivable_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('receivable_id');
            $table->uuid('cash_movement_id')->nullable();
            $table->decimal('amount', 14, 2);
            $table->decimal('exchange_rate', 18, 8);
            $table->timestampsTz();

            $table->foreign('receivable_id')->references('id')->on('finance.receivables')->onDelete('cascade');
            $table->index('tenant_id');
            $table->index('receivable_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance.receivable_payments');
    }
};