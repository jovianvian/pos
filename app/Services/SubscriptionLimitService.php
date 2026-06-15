<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Product;
use App\Models\TenantSubscription;
use App\Models\User;

class SubscriptionLimitService
{
    public function assertCanCreateBranch(int $tenantId): void
    {
        $limit = $this->getLimit($tenantId, 'max_branches');
        if ($limit > 0 && Branch::query()->where('tenant_id', $tenantId)->count() >= $limit) {
            abort(422, 'Batas cabang pada paket langganan sudah tercapai.');
        }
    }

    public function assertCanCreateUser(int $tenantId): void
    {
        $limit = $this->getLimit($tenantId, 'max_users');
        if ($limit > 0 && User::query()->where('tenant_id', $tenantId)->count() >= $limit) {
            abort(422, 'Batas user pada paket langganan sudah tercapai.');
        }
    }

    public function assertCanCreateProduct(int $tenantId): void
    {
        $limit = $this->getLimit($tenantId, 'max_products');
        if ($limit > 0 && Product::query()->where('tenant_id', $tenantId)->count() >= $limit) {
            abort(422, 'Batas produk pada paket langganan sudah tercapai.');
        }
    }

    private function getLimit(int $tenantId, string $key): int
    {
        $sub = TenantSubscription::query()
            ->with('plan')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if (!$sub || !$sub->plan) {
            return 0;
        }

        return (int) ($sub->plan->{$key} ?? 0);
    }
}

