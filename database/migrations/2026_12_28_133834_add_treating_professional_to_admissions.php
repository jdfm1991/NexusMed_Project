<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinical.admissions', function (Blueprint $table) {
            $table->uuid('treating_professional_party_id')->nullable()->after('patient_party_id');

            $table->index('treating_professional_party_id');
        });
    }

    public function down(): void
    {
        Schema::table('clinical.admissions', function (Blueprint $table) {
            $table->dropIndex(['treating_professional_party_id']);
            $table->dropColumn('treating_professional_party_id');
        });
    }
};