<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today();
        $tenantFilter = fn ($query) => $query
            ->when(!$user->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $user->tenant_id))
            ->when(!$user->isSuperAdmin() && $user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id));

        $stats = [
            'products' => Product::query()
                ->when(!$user->isSuperAdmin(), fn ($query) => $query->where('tenant_id', $user->tenant_id))
                ->count(),
            'users' => User::query()
                ->when(!$user->isSuperAdmin(), fn ($query) => $query->where('tenant_id', $user->tenant_id))
                ->when(!$user->isSuperAdmin() && $user->branch_id, fn ($query) => $query->where('branch_id', $user->branch_id))
                ->count(),
            'orders_today' => Order::query()
                ->tap($tenantFilter)
                ->whereDate('created_at', $today)
                ->count(),
            'sales_today' => Order::query()
                ->tap($tenantFilter)
                ->whereDate('created_at', $today)
                ->whereIn('status', ['paid', 'partially_paid'])
                ->sum('grand_total'),
        ];

        $recentOrders = Order::query()
            ->tap($tenantFilter)
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard.index', compact('stats', 'recentOrders'));
    }
}
