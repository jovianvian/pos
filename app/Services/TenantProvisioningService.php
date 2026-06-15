<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TenantProvisioningService
{
    public function provision(array $tenantData, array $ownerData, ?int $planId = null): User
    {
        return DB::transaction(function () use ($tenantData, $ownerData, $planId): User {
            $plan = $planId
                ? SubscriptionPlan::query()->whereKey($planId)->where('is_active', true)->firstOrFail()
                : $this->defaultPlan();

            $tenant = Tenant::query()->create($tenantData + [
                'timezone' => 'Asia/Jakarta',
                'currency' => 'IDR',
                'is_active' => true,
            ]);

            TenantSetting::query()->create([
                'tenant_id' => $tenant->id,
                'invoice_prefix' => 'INV',
                'invoice_padding' => 6,
                'default_tax_rate' => 0,
                'allow_negative_stock' => false,
                'enable_service_charge' => false,
                'service_charge_rate' => 0,
                'enable_discount' => true,
                'enable_customer_selection' => true,
                'require_shift_to_sell' => true,
                'receipt_footer' => 'Terima kasih atas kunjungan Anda.',
            ]);

            TenantSubscription::query()->create([
                'tenant_id' => $tenant->id,
                'subscription_plan_id' => $plan->id,
                'starts_at' => now()->toDateString(),
                'expires_at' => $plan->trial_days ? now()->addDays((int) $plan->trial_days)->toDateString() : now()->addMonth()->toDateString(),
                'status' => 'active',
            ]);

            $this->createTenantRoles($tenant->id);

            $branch = Branch::query()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Cabang Utama',
                'code' => 'MAIN',
                'is_active' => true,
            ]);

            $owner = User::query()->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'name' => $ownerData['name'],
                'email' => $ownerData['email'],
                'password' => $ownerData['password'],
                'is_active' => true,
            ]);

            $ownerRole = Role::query()
                ->where('tenant_id', $tenant->id)
                ->where('code', 'owner_tenant')
                ->firstOrFail();
            $owner->roles()->sync([$ownerRole->id]);

            foreach ([['Cash', 'cash'], ['QRIS', 'qris'], ['Debit', 'debit']] as [$name, $code]) {
                PaymentMethod::query()->create([
                    'tenant_id' => $tenant->id,
                    'name' => $name,
                    'code' => $code,
                    'is_active' => true,
                ]);
            }

            return $owner;
        });
    }

    private function defaultPlan(): SubscriptionPlan
    {
        return SubscriptionPlan::query()->firstOrCreate(
            ['code' => 'trial'],
            [
                'name' => 'Free Trial',
                'max_branches' => 1,
                'max_users' => 2,
                'max_products' => 100,
                'trial_days' => 14,
                'price_monthly' => 0,
                'is_active' => true,
            ]
        );
    }

    private function createTenantRoles(int $tenantId): void
    {
        $roles = [
            'owner_tenant' => 'Owner Tenant',
            'admin_branch' => 'Admin Cabang',
            'cashier' => 'Kasir',
            'kitchen_staff' => 'Staff Dapur',
            'inventory_staff' => 'Staff Inventory',
            'viewer' => 'Viewer',
        ];

        foreach ($roles as $code => $name) {
            Role::query()->firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $code],
                ['name' => $name, 'is_system' => true]
            );
        }

        $tenantPermissionIds = Permission::query()->whereIn('code', [
            'pos.access',
            'kitchen.access',
            'products.manage',
            'branches.manage',
            'stocks.manage',
            'users.manage',
            'reports.read',
            'finance.manage',
            'settings.manage',
        ])->pluck('id')->all();

        Role::query()->where('tenant_id', $tenantId)->where('code', 'owner_tenant')->first()
            ?->permissions()->sync($tenantPermissionIds);

        Role::query()->where('tenant_id', $tenantId)->where('code', 'admin_branch')->first()
            ?->permissions()->sync(Permission::query()->whereIn('code', [
                'pos.access', 'kitchen.access', 'products.manage', 'branches.manage', 'stocks.manage', 'reports.read', 'finance.manage', 'settings.manage',
            ])->pluck('id')->all());

        Role::query()->where('tenant_id', $tenantId)->where('code', 'cashier')->first()
            ?->permissions()->sync(Permission::query()->whereIn('code', ['pos.access'])->pluck('id')->all());

        Role::query()->where('tenant_id', $tenantId)->where('code', 'kitchen_staff')->first()
            ?->permissions()->sync(Permission::query()->whereIn('code', ['kitchen.access'])->pluck('id')->all());

        Role::query()->where('tenant_id', $tenantId)->where('code', 'inventory_staff')->first()
            ?->permissions()->sync(Permission::query()->whereIn('code', ['products.manage', 'stocks.manage'])->pluck('id')->all());

        Role::query()->where('tenant_id', $tenantId)->where('code', 'viewer')->first()
            ?->permissions()->sync(Permission::query()->whereIn('code', ['reports.read'])->pluck('id')->all());
    }
}
