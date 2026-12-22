<?php

namespace App\Http\Middleware;

use App\Models\Identity\Tenant;
use App\Tenancy\TenantContext;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{

    public function handle(Request $request, Closure $next): Response
    {
        Log::info('SetTenantContext AJAX', [
            'tenant_id' => session('current_tenant_id'),
            'session_id' => session()->getId(),
            'is_ajax' => $request->ajax(),
        ]);

        $tenantId = session('current_tenant_id');

        return DB::transaction(function () use ($request, $next, $tenantId) {
            if ($tenantId) {
                DB::statement("SELECT set_config('app.current_tenant_id', ?, true)", [$tenantId]);
            }

            return $next($request);
        });
    }
}
