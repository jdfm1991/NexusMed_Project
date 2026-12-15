<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parties.parties', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 20); // person | organization
            $table->string('name', 255);
            $table->string('tax_id', 20)->nullable();
            $table->string('tax_id_type', 20)->nullable(); // rif | cedula | passport | none
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->text('address')->nullable();
            $table->jsonb('metadata')->default('{}');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('type');
            $table->index('name');
            $table->index('is_active');
        });

        // CHECK constraints con SQL nativo (D-73: varchar + CHECK)
        DB::statement("
            ALTER TABLE parties.parties
            ADD CONSTRAINT parties_type_check
            CHECK (type IN ('person', 'organization'))
        ");

        DB::statement("
            ALTER TABLE parties.parties
            ADD CONSTRAINT parties_tax_id_type_check
            CHECK (tax_id_type IS NULL OR tax_id_type IN ('rif', 'cedula', 'passport', 'none'))
        ");

        // Índice único parcial en tax_id (solo cuando no es null y no está borrado)
        DB::statement("
            CREATE UNIQUE INDEX parties_tax_id_unique
            ON parties.parties (tax_id)
            WHERE deleted_at IS NULL AND tax_id IS NOT NULL
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('parties.parties');
    }
};