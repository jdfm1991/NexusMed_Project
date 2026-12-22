<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = session('current_tenant_id');

        if ($tenantId) {
            DB::statement("SELECT set_config('app.current_tenant_id', ?, false)", [$tenantId]);
            $builder->where($model->getTable() . '.tenant_id', $tenantId);
        }

        $table = $model->getTable();

        $builder->where(function ($query) use ($table, $tenantId) {
            $query->where($table . '.tenant_id', $tenantId);

            if (Schema::hasColumn($table, 'scope')) {
                $query->orWhereIn($table . '.scope', ['platform', 'group']);
            }
        });
    }
}
