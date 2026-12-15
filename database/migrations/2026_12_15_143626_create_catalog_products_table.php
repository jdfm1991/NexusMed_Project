<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog.products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('code', 50);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->uuid('category_id')->nullable();
            $table->uuid('unit_id')->nullable();
            $table->decimal('price_usd', 12, 2)->default(0);
            $table->string('tax_classification', 20)->default('exempt'); // exempt | taxed | exonerated
            $table->boolean('stock_tracked')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'code']);
            $table->index(['tenant_id', 'is_active']);
            $table->index('category_id');
        });

        DB::statement("
            ALTER TABLE catalog.products
            ADD CONSTRAINT products_tax_classification_check
            CHECK (tax_classification IN ('exempt', 'taxed', 'exonerated'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog.products');
    }
};