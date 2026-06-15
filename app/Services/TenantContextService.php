<?php

namespace App\Services;

use App\Models\Tenant;

class TenantContextService
{
    private ?int $tenantId = null;

    public function setTenantId(?int $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    public function getTenantId(): ?int
    {
        return $this->tenantId;
    }

    public function getTenant(): ?Tenant
    {
        $tenantId = $this->getTenantId();
        if (!$tenantId) {
            return null;
        }

        return Tenant::query()->find($tenantId);
    }
}
