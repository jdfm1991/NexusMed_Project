<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing.document_lines', function (Blueprint $table) {
            $table->uuid('distribution_rule_id')->nullable()->after('professional_party_id');
            $table->index('distribution_rule_id');
        });
    }

    public function down(): void
    {
        Schema::table('billing.document_lines', function (Blueprint $table) {
            $table->dropIndex(['distribution_rule_id']);
            $table->dropColumn('distribution_rule_id');
        });
    }
};