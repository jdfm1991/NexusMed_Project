<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity.role_permissions', function (Blueprint $table) {
            $table->uuid('role_id');
            $table->uuid('permission_id');
            $table->timestampTz('created_at')->useCurrent();

            $table->primary(['role_id', 'permission_id']);
            $table->foreign('role_id')->references('id')->on('identity.roles')->onDelete('cascade');
            $table->foreign('permission_id')->references('id')->on('identity.permissions')->onDelete('cascade');
            $table->index('permission_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity.role_permissions');
    }
};