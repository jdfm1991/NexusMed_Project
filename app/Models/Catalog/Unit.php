<?php

namespace App\Models\Catalog;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'catalog.units';

    protected $fillable = [
        'tenant_id',
        'name',
        'abbreviation',
    ];

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'unit_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'unit_id');
    }
}