<?php

namespace App\Models\Identity;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleAssignment extends Model
{
    use HasUuids;
    use BelongsToTenant;

    protected $table = 'identity.role_assignments';

    /**
     * La tabla no tiene created_at/updated_at.
     * Usa assigned_at y revoked_at en su lugar.
     */
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'role_id',
        'tenant_id',
        'scope',
        'assigned_by',
        'assigned_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
