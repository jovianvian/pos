<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\Order;
use App\Models\TableSession;
use App\Models\User;

class TableSessionService
{
    public function open(DiningTable $table, ?User $user = null, ?string $customerName = null, int $guestCount = 1): TableSession
    {
        $session = $this->activeSession($table);
        if ($session) {
            return $session;
        }

        $session = TableSession::query()->create([
            'tenant_id' => $table->tenant_id,
            'branch_id' => $table->branch_id,
            'dining_table_id' => $table->id,
            'opened_by' => $user?->id,
            'customer_name' => $customerName,
            'guest_count' => max(1, $guestCount),
            'status' => 'open',
            'total_amount' => 0,
            'opened_at' => now(),
        ]);

        $table->update(['status' => 'occupied']);

        return $session;
    }

    public function activeSession(DiningTable $table): ?TableSession
    {
        return TableSession::query()
            ->where('tenant_id', $table->tenant_id)
            ->where('dining_table_id', $table->id)
            ->where('status', 'open')
            ->latest('id')
            ->first();
    }

    public function refreshTotal(TableSession $session): void
    {
        $total = Order::query()
            ->where('tenant_id', $session->tenant_id)
            ->where('table_session_id', $session->id)
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->sum('grand_total');

        $session->update(['total_amount' => $total]);
    }

    public function closeIfClear(DiningTable $table, ?User $user = null, ?int $ignoreOrderId = null): void
    {
        $session = $this->activeSession($table);
        if (! $session) {
            $table->update(['status' => 'available']);
            return;
        }

        $hasOpenOrders = Order::query()
            ->where('tenant_id', $session->tenant_id)
            ->where('table_session_id', $session->id)
            ->when($ignoreOrderId, fn ($query) => $query->where('id', '!=', $ignoreOrderId))
            ->whereIn('status', ['pending', 'partially_paid'])
            ->exists();

        if ($hasOpenOrders) {
            $this->refreshTotal($session);
            return;
        }

        $this->refreshTotal($session);
        $session->update([
            'status' => 'closed',
            'closed_by' => $user?->id,
            'closed_at' => now(),
        ]);

        $table->update(['status' => 'available']);
    }
}
