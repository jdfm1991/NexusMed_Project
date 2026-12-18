<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory.purchase_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('purchase_id');
            $table->uuid('product_id'); // referencia lógica a catalog.products
            $table->decimal('quantity', 14, 4);
            $table->decimal('unit_cost', 12, 2);
            $table->timestampsTz();

            $table->foreign('purchase_id')->references('id')->on('inventory.purchases')->onDelete('cascade');
            $table->index('tenant_id');
            $table->index('purchase_id');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory.purchase_items');
    }
};