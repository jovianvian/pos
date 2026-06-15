<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItemModifier;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductModifier;
use App\Models\Shift;
use App\Models\TenantSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class POSCheckoutService
{
    public function checkout(User $cashier, array $payload): Order
    {
        return DB::transaction(function () use ($cashier, $payload): Order {
            $tenantId = (int) $cashier->tenant_id;
            if (!$tenantId) {
                abort(403, 'Pilih tenant aktif sebelum menggunakan POS.');
            }

            $existingOrder = Order::query()
                ->where('tenant_id', $tenantId)
                ->where('idempotency_key', $payload['idempotency_key'])
                ->first();
            if ($existingOrder) {
                return $existingOrder;
            }

            $branch = Branch::query()
                ->whereKey($payload['branch_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->firstOrFail();

            if ($cashier->branch_id && (int) $cashier->branch_id !== (int) $branch->id) {
                abort(403, 'Anda tidak memiliki akses ke cabang ini.');
            }

            $settings = TenantSetting::query()->firstOrCreate(
                ['tenant_id' => $tenantId],
                ['invoice_prefix' => 'INV', 'invoice_padding' => 6]
            );

            $shift = Shift::query()
                ->where('branch_id', $branch->id)
                ->where('cashier_id', $cashier->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($settings->require_shift_to_sell && !$shift) {
                abort(422, 'Buka shift kasir terlebih dahulu.');
            }

            $paymentMethod = PaymentMethod::query()
                ->whereKey($payload['payment_method_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->firstOrFail();

            $customer = $this->resolveCustomer($payload, $tenantId);
            $diningTable = $this->resolveDiningTable($payload, $tenantId, $branch->id);
            $tableSession = $diningTable
                ? app(TableSessionService::class)->open($diningTable, $cashier, $customer?->name)
                : null;
            $items = $this->normalizeItems($payload['items'], $tenantId);
            $subtotal = $items->sum('subtotal');
            $discount = app(PromotionService::class)->resolveDiscount(
                $tenantId,
                $branch->id,
                $items,
                $subtotal,
                $settings,
                $payload['promo_code'] ?? null,
                (float) ($payload['manual_discount'] ?? 0)
            );
            $discountTotal = (float) $discount['amount'];
            $taxableSubtotal = max(0, $subtotal - $discountTotal);
            $taxTotal = round($taxableSubtotal * ((float) $settings->default_tax_rate / 100), 2);
            $serviceCharge = $settings->enable_service_charge
                ? round($taxableSubtotal * ((float) $settings->service_charge_rate / 100), 2)
                : 0;
            $grandTotal = $taxableSubtotal + $taxTotal + $serviceCharge;
            $paidAmount = (float) $payload['paid_amount'];

            if ($paidAmount < $grandTotal) {
                abort(422, 'Pembayaran kurang.');
            }

            $order = Order::query()->create([
                'tenant_id' => $tenantId,
                'branch_id' => $branch->id,
                'cashier_id' => $cashier->id,
                'shift_id' => $shift?->id,
                'customer_id' => $customer?->id,
                'dining_table_id' => $diningTable?->id,
                'table_session_id' => $tableSession?->id,
                'service_mode' => $payload['service_mode'],
                'queue_number' => app(QueueNumberService::class)->next($tenantId, $branch->id),
                'invoice_number' => app(InvoiceNumberService::class)->generate($tenantId),
                'idempotency_key' => $payload['idempotency_key'],
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'tax_total' => $taxTotal,
                'service_charge_total' => $serviceCharge,
                'grand_total' => $grandTotal,
                'paid_total' => $paidAmount,
                'change_amount' => $paidAmount - $grandTotal,
                'status' => 'paid',
                'kitchen_status' => 'pending',
                'notes' => trim(($payload['notes'] ?? '').($discount['label'] ? "\n".$discount['label'] : '')) ?: null,
                'ordered_at' => now(),
                'paid_at' => now(),
            ]);

            foreach ($items as $item) {
                $product = $item['product'];
                $orderItem = OrderItem::query()->create([
                    'tenant_id' => $tenantId,
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'name_snapshot' => $product->name,
                    'sku_snapshot' => $product->sku,
                    'price' => $item['price'],
                    'cost' => $item['cost'],
                    'qty' => $item['qty'],
                    'discount' => 0,
                    'tax' => 0,
                    'subtotal' => $item['subtotal'],
                    'total' => $item['subtotal'],
                    'notes' => $item['note'],
                ]);

                foreach ($item['modifiers'] as $modifier) {
                    OrderItemModifier::query()->create([
                        'tenant_id' => $tenantId,
                        'order_item_id' => $orderItem->id,
                        'product_modifier_id' => $modifier->id,
                        'name_snapshot' => $modifier->name,
                        'price_delta' => $modifier->price_delta,
                        'cost_delta' => $modifier->cost_delta,
                    ]);
                }

                app(StockService::class)->deductForSale(
                    $product,
                    $item['qty'],
                    $branch->id,
                    $order->id,
                    $cashier,
                    (bool) $settings->allow_negative_stock
                );
            }

            Payment::query()->create([
                'tenant_id' => $tenantId,
                'order_id' => $order->id,
                'payment_method_id' => $paymentMethod->id,
                'amount' => $paidAmount,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            if ($shift) {
                $shift->increment('total_sales', $grandTotal);
            }

            if ($diningTable) {
                $diningTable->update(['status' => 'occupied']);
                app(TableSessionService::class)->refreshTotal($tableSession);
            }

            return $order->fresh(['items.modifiers', 'payments', 'diningTable', 'tableSession']);
        });
    }

    private function resolveDiningTable(array $payload, int $tenantId, int $branchId): ?DiningTable
    {
        if ($payload['service_mode'] !== 'dine_in') {
            return null;
        }

        if (empty($payload['dining_table_id'])) {
            abort(422, 'Meja wajib dipilih untuk pesanan dine-in.');
        }

        $table = DiningTable::query()
            ->whereKey($payload['dining_table_id'])
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->whereIn('status', ['available', 'occupied'])
            ->first();

        if (!$table) {
            abort(422, 'Meja tidak tersedia. Pilih meja lain.');
        }

        return $table;
    }

    private function resolveCustomer(array $payload, int $tenantId): ?Customer
    {
        if (empty($payload['customer_id'])) {
            return null;
        }

        return Customer::query()
            ->whereKey($payload['customer_id'])
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->firstOrFail();
    }

    private function normalizeItems(array $payloadItems, int $tenantId)
    {
        $grouped = collect($payloadItems)
            ->map(function (array $item): array {
                $modifierIds = collect($item['modifier_ids'] ?? [])
                    ->map(fn ($id) => (int) $id)
                    ->filter()
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();
                $note = trim((string) ($item['note'] ?? ''));

                return [
                    'product_id' => (int) $item['product_id'],
                    'modifier_ids' => $modifierIds,
                    'note' => $note,
                    'qty' => (float) $item['qty'],
                    'key' => (int) $item['product_id'] . '|' . implode(',', $modifierIds) . '|' . $note,
                ];
            })
            ->groupBy('key')
            ->map(function ($items): array {
                $first = $items->first();

                return [
                    'product_id' => $first['product_id'],
                    'modifier_ids' => $first['modifier_ids'],
                    'note' => $first['note'],
                    'qty' => (float) $items->sum('qty'),
                ];
            })
            ->values();

        $products = Product::query()
            ->whereIn('id', $grouped->pluck('product_id')->unique()->values())
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($products->count() !== $grouped->pluck('product_id')->unique()->count()) {
            abort(422, 'Salah satu produk tidak tersedia.');
        }

        $modifierIds = $grouped->pluck('modifier_ids')->flatten()->unique()->values();
        $modifiers = ProductModifier::query()
            ->whereIn('id', $modifierIds)
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($modifiers->count() !== $modifierIds->count()) {
            abort(422, 'Salah satu modifier menu tidak tersedia.');
        }

        return $grouped->map(function (array $item) use ($products, $modifiers) {
            $product = $products->get($item['product_id']);
            $itemModifiers = collect($item['modifier_ids'])
                ->map(fn (int $modifierId) => $modifiers->get($modifierId))
                ->values();

            $invalidModifier = $itemModifiers->first(
                fn (ProductModifier $modifier) => (int) $modifier->product_id !== (int) $product->id
            );
            if ($invalidModifier) {
                abort(422, 'Modifier tidak cocok dengan produk yang dipilih.');
            }

            $price = (float) $product->sell_price + (float) $itemModifiers->sum('price_delta');
            $cost = (float) $product->cost_price + (float) $itemModifiers->sum('cost_delta');

            return [
                'product' => $product,
                'modifiers' => $itemModifiers,
                'note' => $item['note'] ?: null,
                'qty' => $item['qty'],
                'price' => $price,
                'cost' => $cost,
                'subtotal' => $item['qty'] * $price,
            ];
        })->values();
    }
}
