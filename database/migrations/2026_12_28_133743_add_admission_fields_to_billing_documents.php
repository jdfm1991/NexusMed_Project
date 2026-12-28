<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing.documents', function (Blueprint $table) {
            $table->uuid('patient_party_id')->nullable()->after('client_party_id');
            $table->string('admission_number', 30)->nullable()->after('patient_party_id');

            $table->index('patient_party_id');
            $table->index('admission_number');
        });
    }

    public function down(): void
    {
        Schema::table('billing.documents', function (Blueprint $table) {
            $table->dropIndex(['patient_party_id']);
            $table->dropIndex(['admission_number']);
            $table->dropColumn(['patient_party_id', 'admission_number']);
        });
    }
};