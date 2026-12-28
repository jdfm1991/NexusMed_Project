<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog.currency_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('currency_code', 3)->default('USD');
            $table->decimal('rate', 18, 4);
            $table->date('value_date');
            $table->string('source', 20)->default('bcv'); // bcv | manual
            $table->text('raw_data')->nullable();
            $table->timestampTz('scraped_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['currency_code', 'value_date']);
            $table->index('is_active');
            $table->unique(['currency_code', 'value_date', 'source'], 'currency_rates_unique');
        });

        DB::statement("
            ALTER TABLE catalog.currency_rates
            ADD CONSTRAINT currency_rates_source_check
            CHECK (source IN ('bcv', 'manual'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog.currency_rates');
    }
};