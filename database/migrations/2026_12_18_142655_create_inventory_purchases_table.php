<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory.purchases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('supplier_party_id'); // referencia lógica a parties.parties
            $table->date('purchase_date');
            $table->decimal('total', 14, 2)->default(0);
            $table->string('currency', 3)->default('VES');
            $table->string('status', 20)->default('draft'); // draft | confirmed
            $table->timestampsTz();

            $table->index('tenant_id');
            $table->index(['tenant_id', 'supplier_party_id', 'purchase_date']);
            $table->index(['tenant_id', 'status']);
        });

        DB::statement("
            ALTER TABLE inventory.purchases
            ADD CONSTRAINT purchases_status_check
            CHECK (status IN ('draft', 'confirmed'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory.purchases');
    }
};