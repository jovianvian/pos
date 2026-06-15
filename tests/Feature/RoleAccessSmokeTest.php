<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_cannot_access_kitchen_but_can_access_pos(): void
    {
        [$tenant, $branch] = $this->tenantFixture();
        $cashier = $this->makeUserWithRole($tenant, $branch, 'cashier', 'cashier@example.com');

        $this->actingAs($cashier)
            ->get('/pos')
            ->assertOk();

        $this->actingAs($cashier)
            ->get('/kitchen')
            ->assertForbidden();
    }

    public function test_kitchen_staff_can_view_order_but_cannot_mark_paid(): void
    {
        [$tenant, $branch] = $this->tenantFixture();
        $cashier = $this->makeUserWithRole($tenant, $branch, 'cashier', 'cashier-order@example.com');
        $kitchen = $this->makeUserWithRole($tenant, $branch, 'kitchen_staff', 'kitchen@example.com');
        $paymentMethod = PaymentMethod::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Cash',
            'code' => 'cash',
            'is_active' => true,
        ]);

        $order = Order::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'shift_id' => null,
            'customer_id' => null,
            'cashier_id' => $cashier->id,
            'dining_table_id' => null,
            'table_session_id' => null,
            'invoice_number' => 'INV-TEST-001',
            'queue_number' => 'Q001',
            'service_mode' => 'takeaway',
            'status' => 'pending',
            'kitchen_status' => 'pending',
            'subtotal' => 50000,
            'discount_total' => 0,
            'tax_total' => 0,
            'service_charge_total' => 0,
            'grand_total' => 50000,
            'paid_total' => 0,
            'change_amount' => 0,
            'notes' => 'Test order',
        ]);

        $this->actingAs($kitchen)
            ->get(route('orders.show', $order))
            ->assertOk();

        $this->actingAs($kitchen)
            ->post(route('orders.mark-paid', $order), [
                'payment_method_id' => $paymentMethod->id,
                'amount_paid' => 50000,
            ])
            ->assertForbidden();
    }

    public function test_viewer_can_access_reports_but_not_products(): void
    {
        [$tenant, $branch] = $this->tenantFixture();
        $viewer = $this->makeUserWithRole($tenant, $branch, 'viewer', 'viewer@example.com');

        $this->actingAs($viewer)
            ->get('/reports/sales')
            ->assertOk();

        $this->actingAs($viewer)
            ->get('/products')
            ->assertForbidden();
    }

    public function test_super_admin_can_access_platform_pages_without_tenant_context(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $role = Role::query()->whereNull('tenant_id')->where('code', 'super_admin_saas')->firstOrFail();
        $superAdmin = User::query()->create([
            'tenant_id' => null,
            'branch_id' => null,
            'name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);
        $superAdmin->roles()->sync([$role->id]);

        $this->actingAs($superAdmin)
            ->get('/tenants')
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get('/platform/activity-logs')
            ->assertOk();
    }

    public function test_authenticated_pages_send_no_cache_headers_and_logout_blocks_reentry(): void
    {
        [$tenant, $branch] = $this->tenantFixture();
        $owner = $this->makeUserWithRole($tenant, $branch, 'owner_tenant', 'owner@example.com');

        $dashboard = $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk();

        $cacheControl = (string) $dashboard->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
        $dashboard->assertHeader('Pragma', 'no-cache');

        $this->actingAs($owner)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->get('/dashboard')
            ->assertRedirect('/login');
    }

    private function tenantFixture(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Smoke Tenant',
            'slug' => 'smoke-tenant',
            'is_active' => true,
        ]);

        $plan = SubscriptionPlan::query()->create([
            'name' => 'Smoke Plan',
            'code' => 'smoke',
            'max_branches' => 3,
            'max_users' => 20,
            'max_products' => 500,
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

        $this->seed(RolePermissionSeeder::class);

        $branch = Branch::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'is_active' => true,
        ]);

        return [$tenant, $branch];
    }

    private function makeUserWithRole(Tenant $tenant, Branch $branch, string $roleCode, string $email): User
    {
        $role = Role::query()
            ->where('tenant_id', $tenant->id)
            ->where('code', $roleCode)
            ->firstOrFail();

        $user = User::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => ucfirst($roleCode),
            'email' => $email,
            'password' => 'password123',
            'is_active' => true,
        ]);

        $user->roles()->sync([$role->id]);

        return $user;
    }
}
