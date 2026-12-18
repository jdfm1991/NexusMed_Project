<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory.stock_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('stock_item_id');
            $table->string('movement_type', 20); // purchase | sale | adjustment | return
            $table->decimal('quantity', 14, 4);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->string('reference', 100)->nullable();
            $table->timestampsTz();

            $table->foreign('stock_item_id')->references('id')->on('inventory.stock_items')->onDelete('cascade');
            $table->index('tenant_id');
            $table->index(['tenant_id', 'stock_item_id', 'created_at']);
        });

        DB::statement("
            ALTER TABLE inventory.stock_movements
            ADD CONSTRAINT stock_movements_type_check
            CHECK (movement_type IN ('purchase', 'sale', 'adjustment', 'return'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory.stock_movements');
    }
};