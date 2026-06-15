<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KitchenController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->string('status')->toString() ?: 'active';

        $orders = $this->kitchenQuery($request, $status)
            ->latest('ordered_at')
            ->paginate(12)
            ->withQueryString();

        $orders->getCollection()->transform(fn (Order $order) => $this->attachSpeechText($order));

        return view('kitchen.index', compact('orders', 'status'));
    }

    public function feed(Request $request)
    {
        $status = $request->string('status')->toString() ?: 'active';

        $orders = $this->kitchenQuery($request, $status)
            ->latest('ordered_at')
            ->limit(30)
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'status' => $order->kitchen_status,
                'queue_number' => $order->queue_number,
                'invoice_number' => $order->invoice_number,
                'ordered_at' => optional($order->ordered_at)->toIso8601String(),
                'updated_at' => optional($order->updated_at)->toIso8601String(),
                'speech_text' => $this->buildKitchenSpeech($order),
            ])
            ->values();

        return response()->json(['orders' => $orders]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $user = $request->user();

        abort_unless($user->isSuperAdmin() || (int) $order->tenant_id === (int) $user->tenant_id, 403);
        abort_unless($user->isSuperAdmin() || empty($user->branch_id) || (int) $order->branch_id === (int) $user->branch_id, 403);

        $data = $request->validate([
            'kitchen_status' => ['required', Rule::in(['pending', 'preparing', 'ready', 'served'])],
        ]);

        $this->assertTransitionAllowed($order->kitchen_status, $data['kitchen_status']);

        DB::transaction(function () use ($order, $data): void {
            $order->update(['kitchen_status' => $data['kitchen_status']]);

            if ($data['kitchen_status'] === 'served' && $order->dining_table_id) {
                $order->diningTable()->update(['status' => 'available']);
            }
        });

        return back()->with('success', 'Status dapur berhasil diperbarui.');
    }

    private function assertTransitionAllowed(string $current, string $next): void
    {
        $allowed = [
            'pending' => ['preparing'],
            'preparing' => ['ready'],
            'ready' => ['served'],
            'served' => [],
        ];

        if ($current === $next) {
            return;
        }

        abort_unless(in_array($next, $allowed[$current] ?? [], true), 422, 'Perubahan status dapur tidak valid.');
    }

    private function kitchenQuery(Request $request, string $status): Builder
    {
        $user = $request->user();

        return Order::query()
            ->with(['branch', 'cashier', 'diningTable', 'items.modifiers'])
            ->when(!$user->isSuperAdmin(), fn (Builder $query) => $query->where('tenant_id', $user->tenant_id))
            ->when(!$user->isSuperAdmin() && $user->branch_id, fn (Builder $query) => $query->where('branch_id', $user->branch_id))
            ->when($status === 'active', fn (Builder $query) => $query->whereIn('kitchen_status', ['pending', 'preparing', 'ready']))
            ->when(in_array($status, ['pending', 'preparing', 'ready', 'served'], true), fn (Builder $query) => $query->where('kitchen_status', $status));
    }

    private function attachSpeechText(Order $order): Order
    {
        $order->setAttribute('speech_text', $this->buildKitchenSpeech($order));

        return $order;
    }

    private function buildKitchenSpeech(Order $order): string
    {
        $isEnglish = $this->isEnglishLocale();
        $segments = [];
        $segments[] = $order->queue_number
            ? ($isEnglish ? "New order. Queue number {$order->queue_number}." : "Order baru. Nomor antrean {$order->queue_number}.")
            : ($isEnglish ? "New order {$order->invoice_number}." : "Order baru {$order->invoice_number}.");

        if ($order->diningTable) {
            $segments[] = $isEnglish ? "Table {$order->diningTable->code}." : "Meja {$order->diningTable->code}.";
        }

        if ($order->service_mode) {
            $segments[] = ($isEnglish ? 'Service ' : 'Layanan ') . str_replace('_', ' ', (string) $order->service_mode) . '.';
        }

        $items = $order->items->map(function ($item) use ($isEnglish) {
            $qty = $this->formatKitchenQty((float) $item->qty);
            $text = "{$qty} {$item->name_snapshot}";

            if ($item->modifiers->isNotEmpty()) {
                $text .= ($isEnglish ? ', add ' : ', tambahan ') . $item->modifiers->pluck('name_snapshot')->implode(', ');
            }

            if ($item->notes) {
                $text .= ($isEnglish ? ', note ' : ', catatan ') . $item->notes;
            }

            return $text;
        })->filter()->implode('. ');

        if ($items !== '') {
            $segments[] = ($isEnglish ? "Items: {$items}." : "Pesanan: {$items}.");
        }

        if ($order->notes) {
            $segments[] = $isEnglish ? "Order note: {$order->notes}." : "Catatan order: {$order->notes}.";
        }

        return trim((string) preg_replace('/\s+/', ' ', implode(' ', $segments)));
    }

    private function formatKitchenQty(float $qty): string
    {
        $formatted = number_format($qty, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.') ?: '0';
    }

    private function isEnglishLocale(): bool
    {
        return str_starts_with(strtolower((string) app()->getLocale()), 'en');
    }
}
