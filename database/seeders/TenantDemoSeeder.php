<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\OperationalExpense;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductBundleItem;
use App\Models\ProductModifier;
use App\Models\Promotion;
use App\Models\PromotionRule;
use App\Models\Role;
use App\Models\Stock;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\TenantSubscription;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantDemoSeeder extends Seeder
{
    public function run(): void
    {
        $plans = $this->seedPlans();
        $tenant = $this->seedTenant();

        TenantSubscription::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'subscription_plan_id' => $plans['pro']->id,
                'starts_at' => now()->toDateString(),
                'expires_at' => now()->addYear()->toDateString(),
                'status' => 'active',
            ]
        );

        $branches = $this->seedBranches($tenant);
        $mainBranch = $branches['BATAM-CENTER'];

        $this->seedUsers($tenant, $mainBranch);
        $this->seedPaymentMethods($tenant);
        $categories = $this->seedCategories($tenant);
        $units = $this->seedUnits($tenant);
        $products = $this->seedProducts($tenant, $categories, $units);
        $this->seedBundles($tenant, $categories['Paket Hemat'], $units['paket'], $products);
        $this->seedProductModifiers($tenant, $products);
        $this->seedStocks($tenant, $branches, $products);
        $this->seedDiningTables($tenant, $branches);
        $this->seedCustomers($tenant);
        $this->seedPromotions($tenant, $categories, $products);
        $this->seedOperationalExpenses($tenant, $branches);
    }

    private function seedPlans(): array
    {
        $plans = [
            ['name' => 'Free Trial', 'code' => 'free_trial', 'max_branches' => 1, 'max_users' => 2, 'max_products' => 100, 'trial_days' => 14, 'price_monthly' => 0],
            ['name' => 'Starter', 'code' => 'starter', 'max_branches' => 1, 'max_users' => 3, 'max_products' => 300, 'trial_days' => 0, 'price_monthly' => 99000],
            ['name' => 'Basic', 'code' => 'basic', 'max_branches' => 1, 'max_users' => 5, 'max_products' => 1000, 'trial_days' => 0, 'price_monthly' => 149000],
            ['name' => 'Pro', 'code' => 'pro', 'max_branches' => 10, 'max_users' => 50, 'max_products' => 10000, 'trial_days' => 0, 'price_monthly' => 299000],
            ['name' => 'Enterprise', 'code' => 'enterprise', 'max_branches' => 999, 'max_users' => 999, 'max_products' => 999999, 'trial_days' => 0, 'price_monthly' => 999000],
        ];

        $created = [];
        foreach ($plans as $plan) {
            $created[$plan['code']] = SubscriptionPlan::query()->updateOrCreate(
                ['code' => $plan['code']],
                $plan + ['is_active' => true]
            );
        }

        return $created;
    }

    private function seedTenant(): Tenant
    {
        $tenant = Tenant::query()->updateOrCreate(
            ['slug' => 'mcd-demo'],
            [
                'name' => 'MCD Demo Restaurant',
                'business_email' => 'owner@example.com',
                'business_phone' => '0778-123456',
                'address' => 'Jl. Ahmad Yani No. 12, Batam Center, Batam',
                'currency' => 'IDR',
                'timezone' => 'Asia/Jakarta',
                'is_active' => true,
            ]
        );

        TenantSetting::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'invoice_prefix' => 'MCD',
                'invoice_padding' => 6,
                'default_tax_rate' => 11,
                'allow_negative_stock' => false,
                'enable_service_charge' => false,
                'service_charge_rate' => 0,
                'enable_discount' => true,
                'enable_customer_selection' => true,
                'require_shift_to_sell' => true,
                'receipt_footer' => 'Terima kasih sudah berkunjung. Simpan struk untuk klaim promo berikutnya.',
            ]
        );

        return $tenant;
    }

    private function seedBranches(Tenant $tenant): array
    {
        $branches = [
            ['code' => 'BATAM-CENTER', 'name' => 'MCD Batam Center', 'address' => 'Jl. Ahmad Yani No. 12, Batam Center', 'phone' => '0778-111001'],
            ['code' => 'NAGOYA', 'name' => 'MCD Nagoya Mall', 'address' => 'Nagoya Hill Mall Lantai 1, Batam', 'phone' => '0778-111002'],
            ['code' => 'SEKUPANG', 'name' => 'MCD Sekupang', 'address' => 'Jl. Gajah Mada No. 88, Sekupang', 'phone' => '0778-111003'],
            ['code' => 'TIBAN', 'name' => 'MCD Tiban Center', 'address' => 'Komplek Tiban Center Blok A1, Batam', 'phone' => '0778-111004'],
            ['code' => 'BENGKONG', 'name' => 'MCD Bengkong Drive Thru', 'address' => 'Jl. Bengkong Laut No. 21, Batam', 'phone' => '0778-111005'],
        ];

        $created = [];
        foreach ($branches as $branch) {
            $created[$branch['code']] = Branch::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'code' => $branch['code']],
                $branch + ['is_active' => true]
            );
        }

        return $created;
    }

    private function seedUsers(Tenant $tenant, Branch $branch): void
    {
        $users = [
            ['email' => 'superadmin@example.com', 'name' => 'Super Admin SaaS', 'tenant_id' => null, 'branch_id' => null, 'role' => 'super_admin_saas'],
            ['email' => 'owner@example.com', 'name' => 'Owner MCD Demo', 'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role' => 'owner_tenant'],
            ['email' => 'admin@example.com', 'name' => 'Admin Cabang Batam Center', 'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role' => 'admin_branch'],
            ['email' => 'cashier@example.com', 'name' => 'Kasir Batam Center', 'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role' => 'cashier'],
            ['email' => 'kitchen@example.com', 'name' => 'Staff Dapur Batam Center', 'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role' => 'kitchen_staff'],
            ['email' => 'inventory@example.com', 'name' => 'Inventory Staff Batam Center', 'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role' => 'inventory_staff'],
            ['email' => 'viewer@example.com', 'name' => 'Viewer Finance', 'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role' => 'viewer'],
        ];

        $roles = Role::query()
            ->whereIn('code', array_column($users, 'role'))
            ->get()
            ->keyBy('code');

        foreach ($users as $demoUser) {
            $roleCode = $demoUser['role'];
            unset($demoUser['role']);

            $user = User::query()->updateOrCreate(
                ['email' => $demoUser['email']],
                $demoUser + ['password' => Hash::make('password'), 'is_active' => true]
            );

            if (isset($roles[$roleCode])) {
                $user->roles()->syncWithoutDetaching([$roles[$roleCode]->id]);
            }
        }
    }

    private function seedPaymentMethods(Tenant $tenant): void
    {
        foreach ([
            ['name' => 'Cash', 'code' => 'cash'],
            ['name' => 'QRIS', 'code' => 'qris'],
            ['name' => 'Debit Card', 'code' => 'debit'],
            ['name' => 'Credit Card', 'code' => 'credit_card'],
            ['name' => 'Bank Transfer', 'code' => 'transfer'],
            ['name' => 'E-Wallet', 'code' => 'e_wallet'],
        ] as $method) {
            PaymentMethod::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'code' => $method['code']],
                ['name' => $method['name'], 'is_active' => true]
            );
        }
    }

    private function seedCategories(Tenant $tenant): array
    {
        $categories = ['Burger', 'Ayam', 'Sides', 'Minuman', 'Dessert', 'Paket Hemat', 'Breakfast'];
        $created = [];

        foreach ($categories as $category) {
            $created[$category] = Category::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $category],
                ['slug' => strtolower(str_replace(' ', '-', $category)), 'is_active' => true]
            );
        }

        return $created;
    }

    private function seedUnits(Tenant $tenant): array
    {
        $units = [
            ['name' => 'Pieces', 'symbol' => 'pcs'],
            ['name' => 'Portion', 'symbol' => 'porsi'],
            ['name' => 'Package', 'symbol' => 'paket'],
            ['name' => 'Cup', 'symbol' => 'cup'],
            ['name' => 'Box', 'symbol' => 'box'],
        ];
        $created = [];

        foreach ($units as $unit) {
            $created[$unit['symbol']] = Unit::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'symbol' => $unit['symbol']],
                ['name' => $unit['name'], 'is_active' => true]
            );
        }

        return $created;
    }

    private function seedProducts(Tenant $tenant, array $categories, array $units): array
    {
        $products = [
            ['key' => 'classic_burger', 'category' => 'Burger', 'unit' => 'pcs', 'sku' => 'MCD-BURGER-CLASSIC', 'barcode' => '899100000001', 'name' => 'Classic Burger', 'sell_price' => 28000, 'cost_price' => 15000],
            ['key' => 'cheeseburger', 'category' => 'Burger', 'unit' => 'pcs', 'sku' => 'MCD-BURGER-CHEESE', 'barcode' => '899100000002', 'name' => 'Cheeseburger', 'sell_price' => 33000, 'cost_price' => 18000],
            ['key' => 'double_beef', 'category' => 'Burger', 'unit' => 'pcs', 'sku' => 'MCD-BURGER-DOUBLE', 'barcode' => '899100000003', 'name' => 'Double Beef Burger', 'sell_price' => 45000, 'cost_price' => 25000],
            ['key' => 'fried_chicken', 'category' => 'Ayam', 'unit' => 'pcs', 'sku' => 'MCD-CHICKEN-1PC', 'barcode' => '899100000004', 'name' => 'Fried Chicken 1pc', 'sell_price' => 24000, 'cost_price' => 13000],
            ['key' => 'chicken_nuggets', 'category' => 'Sides', 'unit' => 'box', 'sku' => 'MCD-NUGGETS-6', 'barcode' => '899100000005', 'name' => 'Chicken Nuggets 6pcs', 'sell_price' => 29000, 'cost_price' => 15000],
            ['key' => 'french_fries', 'category' => 'Sides', 'unit' => 'porsi', 'sku' => 'MCD-FRIES-REG', 'barcode' => '899100000006', 'name' => 'French Fries Regular', 'sell_price' => 18000, 'cost_price' => 8000],
            ['key' => 'hash_brown', 'category' => 'Breakfast', 'unit' => 'pcs', 'sku' => 'MCD-HASHBROWN', 'barcode' => '899100000007', 'name' => 'Hash Brown', 'sell_price' => 15000, 'cost_price' => 7000],
            ['key' => 'rice', 'category' => 'Sides', 'unit' => 'porsi', 'sku' => 'MCD-RICE', 'barcode' => '899100000008', 'name' => 'Steamed Rice', 'sell_price' => 8000, 'cost_price' => 3000],
            ['key' => 'cola', 'category' => 'Minuman', 'unit' => 'cup', 'sku' => 'MCD-COLA-REG', 'barcode' => '899100000009', 'name' => 'Cola Regular', 'sell_price' => 12000, 'cost_price' => 5000],
            ['key' => 'iced_tea', 'category' => 'Minuman', 'unit' => 'cup', 'sku' => 'MCD-ICEDTEA', 'barcode' => '899100000010', 'name' => 'Iced Tea', 'sell_price' => 10000, 'cost_price' => 3500],
            ['key' => 'coffee', 'category' => 'Minuman', 'unit' => 'cup', 'sku' => 'MCD-COFFEE', 'barcode' => '899100000011', 'name' => 'Hot Coffee', 'sell_price' => 16000, 'cost_price' => 6000],
            ['key' => 'vanilla_cone', 'category' => 'Dessert', 'unit' => 'pcs', 'sku' => 'MCD-VANILLA-CONE', 'barcode' => '899100000012', 'name' => 'Vanilla Cone', 'sell_price' => 9000, 'cost_price' => 3500],
            ['key' => 'apple_pie', 'category' => 'Dessert', 'unit' => 'pcs', 'sku' => 'MCD-APPLE-PIE', 'barcode' => '899100000013', 'name' => 'Apple Pie', 'sell_price' => 14000, 'cost_price' => 6000],
            ['key' => 'pancake', 'category' => 'Breakfast', 'unit' => 'porsi', 'sku' => 'MCD-PANCAKE', 'barcode' => '899100000014', 'name' => 'Pancake Breakfast', 'sell_price' => 27000, 'cost_price' => 12000],
        ];

        $created = [];
        foreach ($products as $product) {
            $key = $product['key'];
            $category = $categories[$product['category']];
            $unit = $units[$product['unit']];
            unset($product['key'], $product['category'], $product['unit']);

            $created[$key] = Product::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'sku' => $product['sku']],
                $product + [
                    'category_id' => $category->id,
                    'unit_id' => $unit->id,
                    'description' => 'Menu reguler restoran cepat saji demo.',
                    'product_type' => 'physical',
                    'track_stock' => true,
                    'is_active' => true,
                ]
            );
        }

        return $created;
    }

    private function seedBundles(Tenant $tenant, Category $category, Unit $unit, array &$products): void
    {
        $bundles = [
            ['key' => 'paket_burger', 'sku' => 'MCD-PAKET-BURGER', 'barcode' => '899100000101', 'name' => 'Paket Burger Hemat', 'sell_price' => 52000, 'cost_price' => 28000, 'items' => ['classic_burger' => 1, 'french_fries' => 1, 'cola' => 1]],
            ['key' => 'paket_ayam', 'sku' => 'MCD-PAKET-AYAM', 'barcode' => '899100000102', 'name' => 'Paket Ayam Hemat', 'sell_price' => 47000, 'cost_price' => 24000, 'items' => ['fried_chicken' => 1, 'rice' => 1, 'iced_tea' => 1]],
            ['key' => 'paket_nuggets', 'sku' => 'MCD-PAKET-NUGGETS', 'barcode' => '899100000103', 'name' => 'Paket Nuggets Snack', 'sell_price' => 43000, 'cost_price' => 23000, 'items' => ['chicken_nuggets' => 1, 'french_fries' => 1, 'iced_tea' => 1]],
            ['key' => 'paket_breakfast', 'sku' => 'MCD-PAKET-BREAKFAST', 'barcode' => '899100000104', 'name' => 'Paket Breakfast', 'sell_price' => 45000, 'cost_price' => 22000, 'items' => ['pancake' => 1, 'hash_brown' => 1, 'coffee' => 1]],
            ['key' => 'paket_family', 'sku' => 'MCD-PAKET-FAMILY', 'barcode' => '899100000105', 'name' => 'Paket Family Sharing', 'sell_price' => 129000, 'cost_price' => 68000, 'items' => ['double_beef' => 2, 'fried_chicken' => 2, 'french_fries' => 2, 'cola' => 4]],
        ];

        foreach ($bundles as $bundleData) {
            $items = $bundleData['items'];
            $key = $bundleData['key'];
            unset($bundleData['items'], $bundleData['key']);

            $bundle = Product::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'sku' => $bundleData['sku']],
                $bundleData + [
                    'category_id' => $category->id,
                    'unit_id' => $unit->id,
                    'description' => 'Paket menu yang stoknya mengikuti komponen non-paket.',
                    'product_type' => 'bundle',
                    'track_stock' => false,
                    'is_active' => true,
                ]
            );

            $products[$key] = $bundle;

            foreach ($items as $componentKey => $qty) {
                ProductBundleItem::query()->updateOrCreate(
                    ['tenant_id' => $tenant->id, 'bundle_product_id' => $bundle->id, 'component_product_id' => $products[$componentKey]->id],
                    ['qty' => $qty]
                );
            }
        }
    }

    private function seedProductModifiers(Tenant $tenant, array $products): void
    {
        $modifiers = [
            ['classic_burger', 'Extra Cheese', 6000, 2500],
            ['classic_burger', 'Double Patty', 14000, 7000],
            ['cheeseburger', 'Double Cheese', 8000, 3500],
            ['double_beef', 'Extra Beef Patty', 16000, 8000],
            ['fried_chicken', 'Spicy', 0, 0],
            ['fried_chicken', 'Original', 0, 0],
            ['chicken_nuggets', 'BBQ Sauce', 3000, 1000],
            ['french_fries', 'Large Size', 7000, 3000],
            ['cola', 'Large Size', 5000, 1800],
            ['cola', 'No Ice', 0, 0],
            ['iced_tea', 'Less Sugar', 0, 0],
            ['coffee', 'Extra Shot', 7000, 2500],
        ];

        foreach ($modifiers as [$productKey, $name, $priceDelta, $costDelta]) {
            ProductModifier::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'product_id' => $products[$productKey]->id, 'name' => $name],
                ['price_delta' => $priceDelta, 'cost_delta' => $costDelta, 'is_active' => true]
            );
        }
    }

    private function seedStocks(Tenant $tenant, array $branches, array $products): void
    {
        foreach ($branches as $index => $branch) {
            $branchOffset = is_int($index) ? $index : array_search($index, array_keys($branches), true);
            foreach ($products as $product) {
                if ($product->product_type === 'bundle' || ! $product->track_stock) {
                    continue;
                }

                Stock::query()->updateOrCreate(
                    ['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'product_id' => $product->id, 'product_variant_id' => null],
                    ['qty' => 80 + ((int) $branchOffset * 10), 'min_qty' => 10]
                );
            }
        }
    }

    private function seedDiningTables(Tenant $tenant, array $branches): void
    {
        foreach ($branches as $branch) {
            foreach (range(1, 8) as $number) {
                $code = 'T' . str_pad((string) $number, 2, '0', STR_PAD_LEFT);
                DiningTable::query()->updateOrCreate(
                    ['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'code' => $code],
                    [
                        'public_token' => $branch->code . '-' . $code,
                        'name' => 'Meja ' . $number,
                        'capacity' => $number <= 2 ? 2 : 4,
                        'status' => 'available',
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    private function seedCustomers(Tenant $tenant): void
    {
        foreach ([
            ['name' => 'Andi Saputra', 'phone' => '081200000001', 'email' => 'andi.customer@example.com', 'address' => 'Batam Center', 'points' => 120],
            ['name' => 'Bella Natalia', 'phone' => '081200000002', 'email' => 'bella.customer@example.com', 'address' => 'Nagoya', 'points' => 80],
            ['name' => 'Candra Wijaya', 'phone' => '081200000003', 'email' => 'candra.customer@example.com', 'address' => 'Sekupang', 'points' => 45],
            ['name' => 'Dewi Lestari', 'phone' => '081200000004', 'email' => 'dewi.customer@example.com', 'address' => 'Tiban', 'points' => 200],
            ['name' => 'Eko Pratama', 'phone' => '081200000005', 'email' => 'eko.customer@example.com', 'address' => 'Bengkong', 'points' => 60],
        ] as $customer) {
            Customer::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'email' => $customer['email']],
                $customer + ['is_active' => true]
            );
        }
    }

    private function seedPromotions(Tenant $tenant, array $categories, array $products): void
    {
        $promotions = [
            ['name' => 'Diskon Burger Weekday', 'code' => 'BURGER10', 'discount_type' => 'percent', 'discount_value' => 10, 'minimum_purchase' => 30000, 'rule_type' => 'category', 'rule_value' => $categories['Burger']->id],
            ['name' => 'Promo Paket Hemat', 'code' => 'PAKET15', 'discount_type' => 'percent', 'discount_value' => 15, 'minimum_purchase' => 50000, 'rule_type' => 'category', 'rule_value' => $categories['Paket Hemat']->id],
            ['name' => 'Minuman Siang', 'code' => 'DRINK5K', 'discount_type' => 'fixed', 'discount_value' => 5000, 'minimum_purchase' => 25000, 'rule_type' => 'category', 'rule_value' => $categories['Minuman']->id],
            ['name' => 'Nuggets Bundle Deal', 'code' => 'NUGGETS7', 'discount_type' => 'fixed', 'discount_value' => 7000, 'minimum_purchase' => 40000, 'rule_type' => 'product', 'rule_value' => $products['chicken_nuggets']->id],
            ['name' => 'Breakfast Morning', 'code' => 'MORNING12', 'discount_type' => 'percent', 'discount_value' => 12, 'minimum_purchase' => 35000, 'rule_type' => 'category', 'rule_value' => $categories['Breakfast']->id],
        ];

        foreach ($promotions as $promotionData) {
            $ruleType = $promotionData['rule_type'];
            $ruleValue = $promotionData['rule_value'];
            unset($promotionData['rule_type'], $promotionData['rule_value']);

            $promotion = Promotion::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'code' => $promotionData['code']],
                $promotionData + [
                    'starts_at' => now()->subWeek()->toDateString(),
                    'ends_at' => now()->addMonths(3)->toDateString(),
                    'is_active' => true,
                ]
            );

            PromotionRule::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'promotion_id' => $promotion->id, 'rule_type' => $ruleType, 'rule_value' => $ruleValue],
                []
            );
        }
    }

    private function seedOperationalExpenses(Tenant $tenant, array $branches): void
    {
        $mainBranch = $branches['BATAM-CENTER'];
        $expenses = [
            [
                'expense_number' => 'EXP-DEMO-001',
                'category' => 'salary',
                'payee' => 'Tim Operasional Batam Center',
                'description' => 'Gaji kasir dan crew operasional bulan berjalan',
                'amount' => 18500000,
                'payment_method' => 'bank_transfer',
                'reference_number' => 'PAYROLL-DEMO-001',
            ],
            [
                'expense_number' => 'EXP-DEMO-002',
                'category' => 'rent',
                'payee' => 'Mall Batam Center',
                'description' => 'Sewa outlet Batam Center bulan berjalan',
                'amount' => 12000000,
                'payment_method' => 'bank_transfer',
                'reference_number' => 'RENT-DEMO-001',
            ],
            [
                'expense_number' => 'EXP-DEMO-003',
                'category' => 'infrastructure',
                'payee' => 'Vendor POS & Jaringan',
                'description' => 'Maintenance perangkat kasir, printer struk, dan jaringan',
                'amount' => 3500000,
                'payment_method' => 'bank_transfer',
                'reference_number' => 'INFRA-DEMO-001',
            ],
            [
                'expense_number' => 'EXP-DEMO-004',
                'category' => 'utilities',
                'payee' => 'PLN, PDAM, dan Internet Provider',
                'description' => 'Biaya listrik, air, dan internet outlet',
                'amount' => 4250000,
                'payment_method' => 'qris',
                'reference_number' => 'UTIL-DEMO-001',
            ],
            [
                'expense_number' => 'EXP-DEMO-005',
                'category' => 'maintenance',
                'payee' => 'Vendor Kitchen Equipment',
                'description' => 'Servis fryer dan freezer dapur',
                'amount' => 2800000,
                'payment_method' => 'cash',
                'reference_number' => 'MTC-DEMO-001',
            ],
        ];

        foreach ($expenses as $index => $expense) {
            OperationalExpense::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'expense_number' => $expense['expense_number']],
                $expense + [
                    'branch_id' => $mainBranch->id,
                    'created_by' => null,
                    'expense_date' => now()->subDays(5 - $index)->toDateString(),
                    'notes' => 'Data demo laporan akuntansi.',
                ]
            );
        }
    }
}
