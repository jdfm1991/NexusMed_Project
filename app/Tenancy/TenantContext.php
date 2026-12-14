<?php

namespace App\Tenancy;

use App\Models\Identity\Tenant;

class TenantContext
{
    private ?Tenant $current = null;

    public function set(?Tenant $tenant): void
    {
        $this->current = $tenant;
    }

    public function get(): ?Tenant
    {
        return $this->current;
    }

    public function id(): ?string
    {
        return $this->current?->id;
    }

    public function resolved(): bool
    {
        return $this->current !== null;
    }
}