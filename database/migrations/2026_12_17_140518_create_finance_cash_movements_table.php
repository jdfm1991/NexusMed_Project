<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance.cash_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('cash_session_id');
            $table->string('movement_type', 20); // in | out
            $table->string('payment_method', 30); // cash_ves | cash_usd | transfer | pos | cashea | other
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3);
            $table->decimal('exchange_rate', 18, 8)->nullable();
            $table->string('reference', 100)->nullable();
            $table->timestampsTz();

            $table->foreign('cash_session_id')->references('id')->on('finance.cash_sessions')->onDelete('cascade');
            $table->index('tenant_id');
            $table->index(['tenant_id', 'cash_session_id']);
            $table->index('payment_method');
        });

        DB::statement("
            ALTER TABLE finance.cash_movements
            ADD CONSTRAINT cash_movements_type_check
            CHECK (movement_type IN ('in', 'out'))
        ");

        DB::statement("
            ALTER TABLE finance.cash_movements
            ADD CONSTRAINT cash_movements_method_check
            CHECK (payment_method IN ('cash_ves', 'cash_usd', 'transfer', 'pos', 'cashea', 'other'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('finance.cash_movements');
    }
};