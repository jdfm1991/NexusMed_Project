<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog.categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('name', 100);
            $table->uuid('parent_id')->nullable(); // referencia lógica a catalog.categories
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index('tenant_id');
            $table->index('parent_id');
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog.categories');
    }
};