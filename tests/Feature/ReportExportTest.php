<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OperationalExpense;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_exports_return_csv_for_authorized_tenant_user(): void
    {
        [$user] = $this->reportFixture();

        $this->actingAs($user)
            ->get('/reports/sales/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($user)
            ->get('/reports/products/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($user)
            ->get('/reports/stock-movements/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($user)
            ->get('/reports/accounting/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($user)
            ->get('/reports/accounting')
            ->assertOk()
            ->assertSee('Jurnal Debit Kredit');
    }

    private function reportFixture(): array
    {
        $tenant = Tenant::query()->create([
            'name' => 'Report Tenant',
            'slug' => 'report-tenant',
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
            'name' => 'Read Reports',
            'code' => 'reports.read',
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
            'name' => 'Report User',
            'email' => 'report-user@example.com',
            'password' => 'password',
            'is_active' => true,
        ]);
        $user->roles()->attach($role);

        $product = Product::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Burger Export',
            'sku' => 'BRG-EXP',
            'sell_price' => 25000,
            'cost_price' => 12000,
            'product_type' => 'physical',
            'track_stock' => true,
            'is_active' => true,
        ]);

        $paymentMethod = PaymentMethod::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Cash',
            'code' => 'cash',
            'is_active' => true,
        ]);

        $order = Order::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'cashier_id' => $user->id,
            'invoice_number' => 'INV-REPORT-001',
            'subtotal' => 25000,
            'grand_total' => 25000,
            'paid_total' => 25000,
            'status' => 'paid',
            'ordered_at' => now(),
            'paid_at' => now(),
        ]);

        OrderItem::query()->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'product_id' => $product->id,
            'name_snapshot' => $product->name,
            'sku_snapshot' => $product->sku,
            'price' => 25000,
            'cost' => 12000,
            'qty' => 1,
            'subtotal' => 25000,
            'total' => 25000,
        ]);

        Payment::query()->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'payment_method_id' => $paymentMethod->id,
            'amount' => 25000,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        StockMovement::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'movement_type' => 'sale',
            'qty' => -1,
            'stock_before' => 10,
            'stock_after' => 9,
            'reference_type' => Order::class,
            'reference_id' => $order->id,
            'created_by' => $user->id,
        ]);

        OperationalExpense::query()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'created_by' => $user->id,
            'expense_number' => 'EXP-REPORT-001',
            'category' => 'salary',
            'payee' => 'Staff',
            'description' => 'Gaji staff test',
            'amount' => 1500000,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
        ]);

        return [$user, $tenant, $branch, $order];
    }
}
