<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical.admission_diagnoses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('admission_id');
            $table->uuid('cie10_chapter_id');
            $table->string('cie10_code', 20)->nullable(); // Código específico (opcional)
            $table->text('description');
            $table->boolean('is_primary')->default(false);
            $table->uuid('diagnosed_by')->nullable();
            $table->timestampTz('diagnosed_at');
            $table->timestampsTz();

            $table->foreign('admission_id')->references('id')->on('clinical.admissions')->onDelete('cascade');
            $table->index('tenant_id');
            $table->index('admission_id');
            $table->index('cie10_chapter_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical.admission_diagnoses');
    }
};