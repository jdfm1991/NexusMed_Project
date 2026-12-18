<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory.stock_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('product_id'); // referencia lógica a catalog.products
            $table->decimal('current_stock', 14, 4)->default(0);
            $table->decimal('minimum_stock', 14, 4)->default(0);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'product_id'], 'stock_items_unique');
            $table->index('tenant_id');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory.stock_items');
    }
};