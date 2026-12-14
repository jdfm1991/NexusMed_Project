<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = session('current_tenant_id');

        if ($tenantId) {
            // Establecer para RLS
            DB::statement("SET app.current_tenant_id = ?", [$tenantId]);
        } else {
            // Limpiar si no hay tenant
            DB::statement("SET app.current_tenant_id = ''");
        }

        return $next($request);
    }
}