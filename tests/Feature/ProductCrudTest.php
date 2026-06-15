<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_create_non_package_product(): void
    {
        [$user] = $this->productFixture();

        $this->actingAs($user)
            ->post('/products', [
                'name' => 'Big Burger',
                'sku' => 'BRG-001',
                'barcode' => '899000001',
                'sell_price' => 35000,
                'cost_price' => 18000,
                'product_type' => 'physical',
                'track_stock' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'tenant_id' => $user->tenant_id,
            'name' => 'Big Burger',
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);
    }

    public function test_authorized_user_can_create_package_product_with_non_package_items(): void
    {
        [$user] = $this->productFixture();

        $component = Product::query()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Burger Patty',
            'sku' => 'PAT-001',
            'sell_price' => 12000,
            'cost_price' => 7000,
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post('/products', [
                'name' => 'Paket Burger Hemat',
                'sku' => 'PKT-001',
                'sell_price' => 45000,
                'cost_price' => 26000,
                'product_type' => 'bundle',
                'is_active' => '1',
                'bundle_items' => [
                    ['product_id' => $component->id, 'qty' => 2],
                ],
            ])
            ->assertRedirect(route('products.index'));

        $package = Product::query()->where('sku', 'PKT-001')->firstOrFail();

        $this->assertFalse((bool) $package->track_stock);
        $this->assertDatabaseHas('product_bundle_items', [
            'tenant_id' => $user->tenant_id,
            'bundle_product_id' => $package->id,
            'component_product_id' => $component->id,
            'qty' => 2,
        ]);
    }

    public function test_package_product_rejects_other_package_as_component(): void
    {
        [$user] = $this->productFixture();

        $existingPackage = Product::query()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Paket Lama',
            'sku' => 'PKT-OLD',
            'sell_price' => 30000,
            'cost_price' => 20000,
            'product_type' => 'bundle',
            'track_stock' => false,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from('/products/create')
            ->post('/products', [
                'name' => 'Paket Bersarang',
                'sku' => 'PKT-NESTED',
                'sell_price' => 50000,
                'cost_price' => 35000,
                'product_type' => 'bundle',
                'is_active' => '1',
                'bundle_items' => [
                    ['product_id' => $existingPackage->id, 'qty' => 1],
                ],
            ])
            ->assertRedirect('/products/create')
            ->assertSessionHasErrors('bundle_items');

        $this->assertDatabaseMissing('products', [
            'sku' => 'PKT-NESTED',
        ]);
    }

    public function test_authorized_user_can_print_product_barcode(): void
    {
        [$user] = $this->productFixture();

        $product = Product::query()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'QA Test Drink',
            'sku' => 'DRINK-001',
            'barcode' => '899100000001',
            'sell_price' => 12000,
            'cost_price' => 7000,
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('products.barcode', $product))
            ->assertOk()
            ->assertSee('QA Test Drink')
            ->assertSee('899100000001')
            ->assertSee('<svg', false);
    }

    public function test_authorized_user_can_print_all_product_barcodes(): void
    {
        [$user] = $this->productFixture();

        Product::query()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'QA Test Snack',
            'sku' => 'SNACK-001',
            'barcode' => '899100000002',
            'sell_price' => 8000,
            'cost_price' => 4000,
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('products.barcodes.print'))
            ->assertOk()
            ->assertSee('Cetak Semua Barcode Produk')
            ->assertSee('QA Test Snack')
            ->assertSee('<svg', false);
    }

    private function productFixture(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Product Tenant',
            'slug' => 'product-tenant',
            'is_active' => true,
        ]);

        $plan = SubscriptionPlan::query()->create([
            'name' => 'Pro',
            'code' => 'pro',
            'max_products' => 100,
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

        $permission = Permission::query()->create([
            'name' => 'Manage Products',
            'code' => 'products.manage',
        ]);

        $role = Role::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Owner',
            'code' => 'owner_tenant',
            'is_system' => true,
        ]);
        $role->permissions()->attach($permission);

        $user = User::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Product User',
            'email' => 'product-user@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $user->roles()->attach($role);

        return [$user, $tenant, $branch];
    }
}
