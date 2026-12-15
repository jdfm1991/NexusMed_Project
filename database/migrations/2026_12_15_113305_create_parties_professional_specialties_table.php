<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parties.professional_specialties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('party_role_id');
            $table->uuid('specialty_id');
            $table->uuid('tenant_id');
            $table->timestampsTz();

            // FK física dentro del mismo esquema
            $table->foreign('party_role_id')->references('id')->on('parties.party_roles')->onDelete('cascade');

            // specialty_id es referencia lógica a parties.specialties (mismo esquema, pero sin FK física por consistencia)
            // Nota: podría ser FK física porque specialties está en el mismo esquema,
            // pero se mantiene lógica para consistencia con el patrón de D-67.
            $table->unique(['party_role_id', 'specialty_id', 'tenant_id'], 'professional_specialties_unique');
            $table->index('tenant_id');
            $table->index('specialty_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parties.professional_specialties');
    }
};