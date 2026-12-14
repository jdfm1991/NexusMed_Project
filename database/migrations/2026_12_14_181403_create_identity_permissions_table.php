<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('module', 100);
            $table->string('action', 100);
            $table->string('code', 150)->unique();
            $table->text('description')->nullable();
            $table->timestampsTz();

            $table->index('module');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.permissions');
    }
};