<?php

namespace App\Filament\Pages;

use App\Models\Identity\Tenant;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SelectTenant extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::BuildingOffice2;
    protected static string|UnitEnum|null $navigationGroup = 'Configuracion y Seguridad';
    protected static ?string $navigationLabel = 'Seleccionar Clínica';
    protected string $view = 'filament.pages.select-tenant';

    public function getTenants()
    {
        $user = Auth::user();

        // Super-admin ve todos los tenants
        if ($user->is_super_admin) {
            return Tenant::where('is_active', true)->get();
        }

        // Gerente Corporativo y usuarios multi-empresa ven sus tenants asignados
        // (implementación completa en el Bloque 5 con seeders de permisos)
        return Tenant::where('is_active', true)->get();
    }

    public function selectTenant(string $tenantId): void
    {
        session(['current_tenant_id' => $tenantId]);
        $this->redirect(request()->header('Referer') ?? url('/admin'));
    }
}
