<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductModifier;
use App\Models\Role;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\SubscriptionPlan;
use App\Models\TableSession;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableBarcodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_view_table_barcode_label(): void
    {
        [$user, $tenant, $table] = $this->tableFixture();

        $this->actingAs($user)
            ->get(route('dining-tables.barcode', $table))
            ->assertOk()
            ->assertSee('Barcode Meja ' . $table->code)
            ->assertSee($tenant->slug)
            ->assertSee('<svg', false);
    }

    public function test_public_table_menu_can_be_opened_without_login(): void
    {
        [, $tenant, $table] = $this->tableFixture();

        Product::query()->create([
            'tenant_id' => $tenant->id,
            'category_id' => Category::query()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Burger',
                'is_active' => true,
            ])->id,
            'name' => 'Big Burger',
            'sku' => 'BIG-BURGER',
            'sell_price' => 45000,
            'cost_price' => 25000,
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);

        $this->get(route('public.table-order.show', [$tenant, $table->public_token]))
            ->assertOk()
            ->assertSee($tenant->name)
            ->assertSee($table->name)
            ->assertSee('Big Burger');
    }

    public function test_public_table_order_creates_pending_kitchen_order(): void
    {
        [, $tenant, $table] = $this->tableFixture();

        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'category_id' => Category::query()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Burger',
                'is_active' => true,
            ])->id,
            'name' => 'Big Burger',
            'sku' => 'BIG-BURGER',
            'sell_price' => 45000,
            'cost_price' => 25000,
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);

        $this->post(route('public.table-order.store', [$tenant, $table->public_token]), [
            'customer_name' => 'Test Customer',
            'customer_phone' => '08123456789',
            'notes' => 'Tanpa bawang',
            'order_payload' => json_encode([
                'items' => [
                    ['product_id' => $product->id, 'qty' => 2],
                ],
            ]),
        ])
            ->assertRedirect(route('public.table-order.show', [$tenant, $table->public_token]))
            ->assertSessionHas('success');

        $order = Order::query()->with('items')->first();

        $this->assertNotNull($order);
        $this->assertSame('pending', $order->status);
        $this->assertSame('pending', $order->kitchen_status);
        $this->assertSame('dine_in', $order->service_mode);
        $this->assertSame($table->id, $order->dining_table_id);
        $this->assertSame(90000.0, (float) $order->subtotal);
        $this->assertStringContainsString('Sumber: QR meja', $order->notes);
        $this->assertStringContainsString('Tanpa bawang', $order->notes);
        $this->assertCount(1, $order->items);
        $this->assertSame(2.0, (float) $order->items->first()->qty);

        $this->assertSame('occupied', $table->fresh()->status);
        $this->assertNotNull($order->table_session_id);
        $this->assertDatabaseHas('table_sessions', [
            'id' => $order->table_session_id,
            'dining_table_id' => $table->id,
            'status' => 'open',
            'customer_name' => 'Test Customer',
        ]);
    }

    public function test_public_table_order_supports_modifiers_and_item_notes(): void
    {
        [, $tenant, $table] = $this->tableFixture();

        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'category_id' => Category::query()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Burger',
                'is_active' => true,
            ])->id,
            'name' => 'Big Burger',
            'sku' => 'BIG-BURGER',
            'sell_price' => 45000,
            'cost_price' => 25000,
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);
        $modifier = ProductModifier::query()->create([
            'tenant_id' => $tenant->id,
            'product_id' => $product->id,
            'name' => 'Extra Cheese',
            'price_delta' => 6000,
            'cost_delta' => 2500,
            'is_active' => true,
        ]);

        $this->post(route('public.table-order.store', [$tenant, $table->public_token]), [
            'customer_name' => 'Test Customer',
            'order_payload' => json_encode([
                'items' => [
                    [
                        'product_id' => $product->id,
                        'qty' => 2,
                        'modifier_ids' => [$modifier->id],
                        'note' => 'Saus dipisah',
                    ],
                ],
            ]),
        ])->assertRedirect(route('public.table-order.show', [$tenant, $table->public_token]));

        $order = Order::query()->with('items.modifiers')->firstOrFail();
        $item = $order->items->first();

        $this->assertSame(102000.0, (float) $order->subtotal);
        $this->assertSame(51000.0, (float) $item->price);
        $this->assertSame('Saus dipisah', $item->notes);
        $this->assertCount(1, $item->modifiers);
        $this->assertSame('Extra Cheese', $item->modifiers->first()->name_snapshot);
        $this->assertSame(6000.0, (float) $item->modifiers->first()->price_delta);
    }

    public function test_cashier_can_mark_public_table_order_as_paid_and_deduct_stock(): void
    {
        [$user, $tenant, $table] = $this->tableFixture();

        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'category_id' => Category::query()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Burger',
                'is_active' => true,
            ])->id,
            'name' => 'Big Burger',
            'sku' => 'BIG-BURGER',
            'sell_price' => 45000,
            'cost_price' => 25000,
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);

        Stock::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $table->branch_id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'qty' => 5,
            'min_qty' => 0,
        ]);

        $paymentMethod = PaymentMethod::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Cash',
            'code' => 'cash',
            'is_active' => true,
        ]);

        $this->post(route('public.table-order.store', [$tenant, $table->public_token]), [
            'customer_name' => 'Test Customer',
            'order_payload' => json_encode([
                'items' => [
                    ['product_id' => $product->id, 'qty' => 2],
                ],
            ]),
        ]);

        $order = Order::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('orders.mark-paid', $order), [
                'payment_method_id' => $paymentMethod->id,
                'amount_paid' => 100000,
            ])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame('paid', $order->status);
        $this->assertSame(90000.0, (float) $order->paid_total);
        $this->assertSame(10000.0, (float) $order->change_amount);
        $this->assertSame(3.0, (float) Stock::query()->where('product_id', $product->id)->firstOrFail()->qty);
        $this->assertSame('available', $table->fresh()->status);
        $this->assertSame(1, Payment::query()->where('order_id', $order->id)->count());
        $this->assertSame(1, StockMovement::query()->where('reference_id', $order->id)->where('movement_type', 'sale')->count());
        $this->assertSame('closed', TableSession::query()->firstOrFail()->status);
    }

    public function test_user_can_open_and_close_clear_table_session(): void
    {
        [$user, , $table] = $this->tableFixture();

        $this->actingAs($user)
            ->post(route('dining-tables.open-session', $table), [
                'customer_name' => 'Walk In',
                'guest_count' => 3,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $session = TableSession::query()->firstOrFail();
        $this->assertSame('open', $session->status);
        $this->assertSame('occupied', $table->fresh()->status);
        $this->assertSame('Walk In', $session->customer_name);
        $this->assertSame(3, $session->guest_count);

        $this->actingAs($user)
            ->post(route('dining-tables.close-session', $table))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('closed', $session->fresh()->status);
        $this->assertSame('available', $table->fresh()->status);
    }

    private function tableFixture(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Table Tenant',
            'slug' => 'table-tenant',
            'is_active' => true,
        ]);

        $plan = SubscriptionPlan::query()->create([
            'name' => 'Trial',
            'code' => 'trial',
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
            'name' => 'Manage Branches',
            'code' => 'branches.manage',
        ]);
        $posPermission = Permission::query()->create([
            'name' => 'Access POS',
            'code' => 'pos.access',
        ]);

        $role = Role::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Owner',
            'code' => 'owner_tenant',
            'is_system' => true,
        ]);
        $role->permissions()->attach([$permission->id, $posPermission->id]);

        $user = User::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Table User',
            'email' => 'table-user@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $user->roles()->attach($role);

        $table = DiningTable::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'code' => 'T01',
            'public_token' => 'TABLE-TOKEN-01',
            'name' => 'Meja T01',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);

        return [$user, $tenant, $table];
    }
}
