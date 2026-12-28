<?php

namespace Tests\Helpers;

use App\Models\Identity\Tenant;
use Illuminate\Support\Facades\DB;

trait TenantTestHelper
{
    protected function setTenant(Tenant $tenant): void
    {
        session(['current_tenant_id' => $tenant->id]);
        DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$tenant->id]);
    }

    protected function clearTenant(): void
    {
        session()->forget('current_tenant_id');
        DB::statement("SELECT set_config('app.current_tenant_id', '', false)");
    }
}