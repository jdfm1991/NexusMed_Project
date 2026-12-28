<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical.admissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('admission_number', 30); // Número secuencial por tenant
            $table->uuid('patient_party_id');
            $table->string('type', 20); // ambulatory | hospitalization | emergency
            $table->string('status', 20)->default('open'); // open | discharged | invoiced
            $table->timestampTz('admission_date');
            $table->timestampTz('discharge_date')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('discharged_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'status']);
            $table->index('patient_party_id');
            $table->unique(['tenant_id', 'admission_number'], 'admissions_number_unique');
        });

        DB::statement("
            ALTER TABLE clinical.admissions
            ADD CONSTRAINT admissions_type_check
            CHECK (type IN ('ambulatory', 'hospitalization', 'emergency'))
        ");

        DB::statement("
            ALTER TABLE clinical.admissions
            ADD CONSTRAINT admissions_status_check
            CHECK (status IN ('open', 'discharged', 'invoiced'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('clinical.admissions');
    }
};