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

        if ($tenantId) {
            $builder->where(function ($query) use ($tenantId, $model) {
                $query->where($model->getTable() . '.tenant_id', $tenantId)
                    ->orWhereIn($model->getTable() . '.scope', ['platform', 'group']);
            });
        }
    }
}
