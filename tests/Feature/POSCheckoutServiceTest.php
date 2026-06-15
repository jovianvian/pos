<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductModifier;
use App\Models\Promotion;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\TableSession;
use App\Models\User;
use App\Services\POSCheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class POSCheckoutServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_creates_order_payment_and_stock_movement(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Demo Restaurant',
            'slug' => 'demo-restaurant',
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
            'require_shift_to_sell' => false,
        ]);

        $branch = Branch::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Cabang Utama',
            'code' => 'MAIN',
            'is_active' => true,
        ]);

        $cashier = User::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Kasir Test',
            'email' => 'kasir-test@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Burger Test',
            'sku' => 'BRG-TEST',
            'sell_price' => 25000,
            'cost_price' => 12000,
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);

        Stock::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'qty' => 10,
            'min_qty' => 2,
        ]);

        $paymentMethod = PaymentMethod::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Cash',
            'code' => 'cash',
            'is_active' => true,
        ]);

        $order = app(POSCheckoutService::class)->checkout($cashier, [
            'branch_id' => $branch->id,
            'service_mode' => 'takeaway',
            'dining_table_id' => null,
            'customer_id' => null,
            'idempotency_key' => (string) str()->uuid(),
            'payment_method_id' => $paymentMethod->id,
            'paid_amount' => 50000,
            'promo_code' => null,
            'manual_discount' => 0,
            'notes' => null,
            'items' => [
                ['product_id' => $product->id, 'qty' => 2],
            ],
        ]);

        $this->assertSame('paid', $order->status);
        $this->assertSame('takeaway', $order->service_mode);
        $this->assertEquals(50000, (float) $order->grand_total);
        $this->assertEquals(0, (float) $order->change_amount);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'name_snapshot' => 'Burger Test',
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_method_id' => $paymentMethod->id,
            'status' => 'paid',
        ]);
        $this->assertEquals(8, (float) Stock::query()->where('product_id', $product->id)->value('qty'));
        $this->assertSame(1, StockMovement::query()->where('reference_id', $order->id)->where('movement_type', 'sale')->count());
    }

    public function test_checkout_applies_best_promotion_discount(): void
    {
        [$tenant, $branch, $cashier, $product, $paymentMethod] = $this->checkoutFixture();

        Promotion::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Promo Grand Opening',
            'code' => 'OPENING10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'minimum_purchase' => 0,
            'is_active' => true,
        ]);

        $order = app(POSCheckoutService::class)->checkout($cashier, [
            'branch_id' => $branch->id,
            'service_mode' => 'takeaway',
            'dining_table_id' => null,
            'customer_id' => null,
            'idempotency_key' => (string) str()->uuid(),
            'payment_method_id' => $paymentMethod->id,
            'paid_amount' => 50000,
            'promo_code' => 'OPENING10',
            'manual_discount' => 1000,
            'notes' => null,
            'items' => [
                ['product_id' => $product->id, 'qty' => 2],
            ],
        ]);

        $this->assertEquals(50000, (float) $order->subtotal);
        $this->assertEquals(5000, (float) $order->discount_total);
        $this->assertEquals(45000, (float) $order->grand_total);
        $this->assertEquals(5000, (float) $order->change_amount);
        $this->assertStringContainsString('Promo OPENING10', (string) $order->notes);
        $this->assertEquals(8, (float) Stock::query()->where('product_id', $product->id)->value('qty'));
    }

    public function test_checkout_supports_product_modifiers_and_item_note(): void
    {
        [$tenant, $branch, $cashier, $product, $paymentMethod] = $this->checkoutFixture();
        $modifier = ProductModifier::query()->create([
            'tenant_id' => $tenant->id,
            'product_id' => $product->id,
            'name' => 'Extra Cheese',
            'price_delta' => 6000,
            'cost_delta' => 2500,
            'is_active' => true,
        ]);

        $order = app(POSCheckoutService::class)->checkout($cashier, [
            'branch_id' => $branch->id,
            'service_mode' => 'takeaway',
            'dining_table_id' => null,
            'customer_id' => null,
            'idempotency_key' => (string) str()->uuid(),
            'payment_method_id' => $paymentMethod->id,
            'paid_amount' => 70000,
            'promo_code' => null,
            'manual_discount' => 0,
            'notes' => null,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 2,
                    'modifier_ids' => [$modifier->id],
                    'note' => 'Saus dipisah',
                ],
            ],
        ]);

        $order->load('items.modifiers');
        $item = $order->items->first();

        $this->assertEquals(62000, (float) $order->grand_total);
        $this->assertEquals(8000, (float) $order->change_amount);
        $this->assertEquals(31000, (float) $item->price);
        $this->assertSame('Saus dipisah', $item->notes);
        $this->assertCount(1, $item->modifiers);
        $this->assertSame('Extra Cheese', $item->modifiers->first()->name_snapshot);
        $this->assertEquals(8, (float) Stock::query()->where('product_id', $product->id)->value('qty'));
    }

    public function test_dine_in_checkout_opens_and_reuses_table_session(): void
    {
        [$tenant, $branch, $cashier, $product, $paymentMethod] = $this->checkoutFixture();
        $table = DiningTable::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'code' => 'T01',
            'public_token' => 'T01-TOKEN',
            'name' => 'Meja T01',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);

        $firstOrder = app(POSCheckoutService::class)->checkout($cashier, [
            'branch_id' => $branch->id,
            'service_mode' => 'dine_in',
            'dining_table_id' => $table->id,
            'customer_id' => null,
            'idempotency_key' => (string) str()->uuid(),
            'payment_method_id' => $paymentMethod->id,
            'paid_amount' => 30000,
            'promo_code' => null,
            'manual_discount' => 0,
            'notes' => null,
            'items' => [
                ['product_id' => $product->id, 'qty' => 1],
            ],
        ]);

        $secondOrder = app(POSCheckoutService::class)->checkout($cashier, [
            'branch_id' => $branch->id,
            'service_mode' => 'dine_in',
            'dining_table_id' => $table->id,
            'customer_id' => null,
            'idempotency_key' => (string) str()->uuid(),
            'payment_method_id' => $paymentMethod->id,
            'paid_amount' => 30000,
            'promo_code' => null,
            'manual_discount' => 0,
            'notes' => null,
            'items' => [
                ['product_id' => $product->id, 'qty' => 1],
            ],
        ]);

        $this->assertSame('occupied', $table->fresh()->status);
        $this->assertSame($firstOrder->table_session_id, $secondOrder->table_session_id);
        $this->assertSame(1, TableSession::query()->where('dining_table_id', $table->id)->where('status', 'open')->count());
        $this->assertEquals(50000, (float) TableSession::query()->firstOrFail()->total_amount);
    }

    private function checkoutFixture(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Demo Restaurant Fixture',
            'slug' => 'demo-restaurant-fixture',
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
            'require_shift_to_sell' => false,
        ]);

        $branch = Branch::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Cabang Fixture',
            'code' => 'FIX',
            'is_active' => true,
        ]);

        $cashier = User::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Kasir Fixture',
            'email' => 'kasir-fixture@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Paket Burger Fixture',
            'sku' => 'PKT-FIX',
            'sell_price' => 25000,
            'cost_price' => 12000,
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);

        Stock::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'qty' => 10,
            'min_qty' => 2,
        ]);

        $paymentMethod = PaymentMethod::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Cash',
            'code' => 'cash',
            'is_active' => true,
        ]);

        return [$tenant, $branch, $cashier, $product, $paymentMethod];
    }
}
