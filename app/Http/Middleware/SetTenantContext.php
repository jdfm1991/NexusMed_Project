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

        if (auth()->user()?->is_super_admin) {
            DB::statement("SELECT set_config('app.is_super_admin', 'true', false)");
        }

        if ($tenantId) {
            DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$tenantId]);
        } else {
            DB::statement("SELECT set_config('app.current_tenant_id', '', false)");
        }

        return $next($request);
    }
}
