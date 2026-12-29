<?php

namespace App\Models\Identity;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasUuids;
    use SoftDeletes;
    use HasFactory;

    protected $table = 'identity.users';

    protected $fillable = [
        'email',
        'password_hash',
        'name',
        'is_active',
        'is_super_admin',
        'last_login_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Laravel Auth espera el atributo "password".
     * Lo mapeamos a "password_hash".
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function roleAssignments(): HasMany
    {
        return $this->hasMany(RoleAssignment::class, 'user_id');
    }

    public function hasRole(string $roleName): bool
    {
        return $this->roleAssignments()
            ->whereHas('role', fn($q) => $q->where('name', $roleName))
            ->whereNull('revoked_at')
            ->exists();
    }
}
