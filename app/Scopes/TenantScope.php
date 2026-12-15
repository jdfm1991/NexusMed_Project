<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = session('current_tenant_id');

        if (! $tenantId) {
            return; // Sin tenant activo, no filtra (Super-admin/Gerente Corp)
        }

        $table = $model->getTable();

        $builder->where(function ($query) use ($table, $tenantId) {
            $query->where($table . '.tenant_id', $tenantId);

            // Si la tabla tiene columna 'scope', incluir platform/group
            if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'scope')) {
                $query->orWhereIn($table . '.scope', ['platform', 'group']);
            }
        });
    }
}