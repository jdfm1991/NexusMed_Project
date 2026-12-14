<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.tenants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('group_id')->nullable(); // UUID fijo en MVP (D-75)
            $table->string('name', 255);
            $table->string('rif', 20)->unique();
            $table->text('address')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->jsonb('settings')->default('{}');
            $table->timestampsTz();

            $table->index('group_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.tenants');
    }
};