<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\TenantSetting;
use App\Services\StockService;
use App\Services\TableSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function show(Request $request, Order $order)
    {
        $user = $request->user();

        abort_unless($user->isSuperAdmin() || $order->tenant_id === $user->tenant_id, 403);
        abort_unless($user->isSuperAdmin() || empty($user->branch_id) || $order->branch_id === $user->branch_id, 403);

        $order->load(['branch', 'cashier', 'diningTable', 'tableSession', 'items.modifiers', 'payments.paymentMethod']);
        $settings = TenantSetting::query()->where('tenant_id', $order->tenant_id)->first();
        $paymentMethods = PaymentMethod::query()
            ->where('tenant_id', $order->tenant_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('orders.show', compact('order', 'settings', 'paymentMethods'));
    }

    public function markPaid(Request $request, Order $order, StockService $stockService, TableSessionService $tableSessionService)
    {
        $user = $request->user();

        abort_unless($user->isSuperAdmin() || $order->tenant_id === $user->tenant_id, 403);
        abort_unless($user->isSuperAdmin() || empty($user->branch_id) || $order->branch_id === $user->branch_id, 403);
        abort_unless(in_array($order->status, ['pending', 'partially_paid'], true), 422, 'Order ini tidak dalam status yang bisa dibayar.');

        $data = $request->validate([
            'payment_method_id' => [
                'required',
                'integer',
                Rule::exists('payment_methods', 'id')->where('tenant_id', $order->tenant_id),
            ],
            'amount_paid' => ['required', 'numeric', 'min:' . max(1, (float) $order->grand_total)],
        ]);

        DB::transaction(function () use ($order, $user, $data, $stockService, $tableSessionService): void {
            $order->loadMissing('items');
            $settings = TenantSetting::query()->where('tenant_id', $order->tenant_id)->first();
            $allowNegativeStock = (bool) ($settings?->allow_negative_stock ?? false);

            foreach ($order->items as $item) {
                $product = Product::query()
                    ->where('tenant_id', $order->tenant_id)
                    ->where('id', $item->product_id)
                    ->firstOrFail();

                $stockService->deductForSale(
                    $product,
                    (float) $item->qty,
                    $order->branch_id,
                    $order->id,
                    $user,
                    $allowNegativeStock
                );
            }

            $amountPaid = (float) $data['amount_paid'];

            Payment::query()->create([
                'tenant_id' => $order->tenant_id,
                'order_id' => $order->id,
                'payment_method_id' => $data['payment_method_id'],
                'amount' => $order->grand_total,
                'status' => 'paid',
                'reference_no' => null,
                'notes' => 'Pembayaran order pending/QR meja',
                'paid_at' => now(),
            ]);

            $order->update([
                'cashier_id' => $user->id,
                'paid_total' => $order->grand_total,
                'change_amount' => $amountPaid - (float) $order->grand_total,
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            if ($order->diningTable) {
                $tableSessionService->closeIfClear($order->diningTable, $user, $order->id);
            }
        });

        return redirect()->route('orders.show', $order)->with('success', 'Order berhasil dibayar dan stok sudah diperbarui.');
    }
}
