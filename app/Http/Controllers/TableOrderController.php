<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItemModifier;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductModifier;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use App\Services\InvoiceNumberService;
use App\Services\QueueNumberService;
use App\Services\TableSessionService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TableOrderController extends Controller
{
    public function show(Tenant $tenant, DiningTable $diningTable)
    {
        $table = $diningTable;

        abort_if(! $tenant->is_active, Response::HTTP_NOT_FOUND);
        abort_if($table->tenant_id !== $tenant->id || ! $table->is_active || $table->status === 'inactive', Response::HTTP_NOT_FOUND);

        $products = Product::query()
            ->with(['category', 'modifiers' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('category_id')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Product $product) => $product->category?->name ?? 'Menu Lainnya');

        return view('public_order.table', compact('tenant', 'table', 'products'));
    }

    public function store(Request $request, Tenant $tenant, DiningTable $diningTable)
    {
        $table = $diningTable;

        abort_if(! $tenant->is_active, Response::HTTP_NOT_FOUND);
        abort_if($table->tenant_id !== $tenant->id || ! $table->is_active || $table->status === 'inactive', Response::HTTP_NOT_FOUND);

        $payload = json_decode((string) $request->input('order_payload'), true);
        if (! is_array($payload)) {
            return back()->withErrors(['order_payload' => 'Keranjang pesanan tidak valid.'])->withInput();
        }

        $data = Validator::make([
            'customer_name' => $request->input('customer_name'),
            'customer_phone' => $request->input('customer_phone'),
            'notes' => $request->input('notes'),
            'items' => $payload['items'] ?? null,
        ], [
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'min:1', 'max:99'],
            'items.*.modifier_ids' => ['nullable', 'array'],
            'items.*.modifier_ids.*' => ['integer'],
            'items.*.note' => ['nullable', 'string', 'max:160'],
        ])->validate();

        $order = DB::transaction(function () use ($tenant, $table, $data): Order {
            $items = $this->normalizeItems($data['items'], $tenant->id);
            $subtotal = $items->sum('subtotal');
            $settings = TenantSetting::query()->firstOrCreate(
                ['tenant_id' => $tenant->id],
                ['invoice_prefix' => 'INV', 'invoice_padding' => 6]
            );
            $taxTotal = round($subtotal * ((float) $settings->default_tax_rate / 100), 2);
            $serviceCharge = $settings->enable_service_charge
                ? round($subtotal * ((float) $settings->service_charge_rate / 100), 2)
                : 0;
            $grandTotal = $subtotal + $taxTotal + $serviceCharge;
            $systemUser = $this->resolveTenantSystemUser($tenant->id, $table->branch_id);
            $tableSession = app(TableSessionService::class)->open(
                $table,
                $systemUser,
                $data['customer_name'],
                1
            );

            $order = Order::query()->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $table->branch_id,
                'cashier_id' => $systemUser->id,
                'shift_id' => null,
                'customer_id' => null,
                'dining_table_id' => $table->id,
                'table_session_id' => $tableSession->id,
                'service_mode' => 'dine_in',
                'queue_number' => app(QueueNumberService::class)->next($tenant->id, $table->branch_id),
                'invoice_number' => app(InvoiceNumberService::class)->generate($tenant->id),
                'idempotency_key' => (string) str()->uuid(),
                'subtotal' => $subtotal,
                'discount_total' => 0,
                'tax_total' => $taxTotal,
                'service_charge_total' => $serviceCharge,
                'grand_total' => $grandTotal,
                'paid_total' => 0,
                'change_amount' => 0,
                'status' => 'pending',
                'kitchen_status' => 'pending',
                'notes' => $this->publicOrderNotes($data),
                'ordered_at' => now(),
                'paid_at' => null,
            ]);

            foreach ($items as $item) {
                $product = $item['product'];
                $orderItem = OrderItem::query()->create([
                    'tenant_id' => $tenant->id,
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
                        'tenant_id' => $tenant->id,
                        'order_item_id' => $orderItem->id,
                        'product_modifier_id' => $modifier->id,
                        'name_snapshot' => $modifier->name,
                        'price_delta' => $modifier->price_delta,
                        'cost_delta' => $modifier->cost_delta,
                    ]);
                }
            }

            app(TableSessionService::class)->refreshTotal($tableSession);

            return $order;
        });

        return redirect()
            ->route('public.table-order.show', [$tenant, $table->public_token])
            ->with('success', "Pesanan berhasil dikirim. Nomor antrean Anda #{$order->queue_number}.");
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
            abort(422, 'Salah satu menu sudah tidak tersedia.');
        }

        $modifierIds = $grouped->pluck('modifier_ids')->flatten()->unique()->values();
        $modifiers = ProductModifier::query()
            ->whereIn('id', $modifierIds)
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($modifiers->count() !== $modifierIds->count()) {
            abort(422, 'Salah satu modifier menu sudah tidak tersedia.');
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
                abort(422, 'Modifier tidak cocok dengan menu yang dipilih.');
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

    private function resolveTenantSystemUser(int $tenantId, int $branchId): User
    {
        $baseQuery = fn () => User::query()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('id');

        $user = $baseQuery()
            ->whereHas('roles', fn ($query) => $query->where('code', 'cashier'))
            ->first();

        $user ??= $baseQuery()
            ->whereHas('roles', fn ($query) => $query->whereIn('code', ['admin_branch', 'owner_tenant']))
            ->first();

        $user ??= User::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->first();

        abort_unless($user, 422, 'Tenant belum memiliki user aktif untuk menerima order meja.');

        return $user;
    }

    private function publicOrderNotes(array $data): string
    {
        $lines = [
            'Sumber: QR meja',
            'Nama pelanggan: ' . $data['customer_name'],
        ];

        if (! empty($data['customer_phone'])) {
            $lines[] = 'Telepon: ' . $data['customer_phone'];
        }

        if (! empty($data['notes'])) {
            $lines[] = 'Catatan: ' . $data['notes'];
        }

        return implode("\n", $lines);
    }
}
