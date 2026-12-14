<?php

namespace App\Http\Middleware;

use App\Models\Identity\Tenant;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = session('current_tenant_id');
        $tenant = $tenantId ? Tenant::find($tenantId) : null;

        app(TenantContext::class)->set($tenant);

        if ($tenant) {
            // set_config acepta parámetros vinculados, SET no
            DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$tenant->id]);
        } else {
            DB::statement("SELECT set_config('app.current_tenant_id', '', false)");
        }

        return $next($request);
    }
}