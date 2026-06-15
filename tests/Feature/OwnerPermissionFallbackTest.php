<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerPermissionFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_shift_even_when_permission_pivot_is_not_synced(): void
    {
        [$owner, $branch] = $this->ownerFixtureWithoutPermissions();

        $this->actingAs($owner)
            ->post('/shifts/open', [
                'branch_id' => $branch->id,
                'opening_cash' => 250000,
            ])
            ->assertRedirect(route('pos.index', ['branch_id' => $branch->id]));

        $this->assertDatabaseHas('shifts', [
            'tenant_id' => $owner->tenant_id,
            'branch_id' => $branch->id,
            'cashier_id' => $owner->id,
            'status' => 'open',
        ]);
    }

    public function test_owner_cannot_access_saas_tenant_management_without_super_admin_role(): void
    {
        [$owner] = $this->ownerFixtureWithoutPermissions();

        $this->actingAs($owner)
            ->get('/tenants')
            ->assertForbidden();
    }

    private function ownerFixtureWithoutPermissions(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Owner Permission Tenant',
            'slug' => 'owner-permission-tenant',
            'is_active' => true,
        ]);

        $plan = SubscriptionPlan::query()->create([
            'name' => 'Pro',
            'code' => 'pro',
            'max_branches' => 3,
            'max_users' => 20,
            'max_products' => 5000,
            'trial_days' => 14,
            'is_active' => true,
        ]);

        TenantSubscription::query()->create([
            'tenant_id' => $tenant->id,
            'subscription_plan_id' => $plan->id,
            'starts_at' => now(),
            'expires_at' => now()->addDays(14),
            'status' => 'active',
        ]);

        $branch = Branch::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'is_active' => true,
        ]);

        $role = Role::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Owner Tenant',
            'code' => 'owner_tenant',
            'is_system' => true,
        ]);

        $owner = User::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => null,
            'name' => 'Owner User',
            'email' => 'owner-permission@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $owner->roles()->attach($role);

        return [$owner, $branch, $tenant];
    }
}
