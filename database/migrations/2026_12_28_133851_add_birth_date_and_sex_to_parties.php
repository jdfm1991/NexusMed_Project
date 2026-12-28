<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parties.parties', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->after('tax_id_type');
            $table->string('sex', 10)->nullable()->after('birth_date');

            $table->index('birth_date');
        });

        DB::statement("
            ALTER TABLE parties.parties
            ADD CONSTRAINT parties_sex_check
            CHECK (sex IS NULL OR sex IN ('male', 'female', 'other'))
        ");
    }

    public function down(): void
    {
        Schema::table('parties.parties', function (Blueprint $table) {
            $table->dropIndex(['birth_date']);
            $table->dropColumn(['birth_date', 'sex']);
        });
    }
};