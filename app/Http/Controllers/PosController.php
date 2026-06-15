<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Shift;
use App\Models\TenantSetting;
use App\Services\POSCheckoutService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;
        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->when($user->branch_id, fn ($query) => $query->whereKey($user->branch_id))
            ->orderBy('name')
            ->get();
        $selectedBranch = $branches->firstWhere('id', $request->integer('branch_id')) ?? $branches->first();
        $products = Product::query()
            ->with(['category', 'modifiers' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $categories = Category::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get();
        $paymentMethods = PaymentMethod::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $customers = Customer::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $diningTables = $selectedBranch
            ? DiningTable::query()
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $selectedBranch->id)
                ->where('is_active', true)
                ->where('status', 'available')
                ->orderBy('code')
                ->get()
            : collect();
        $activeShift = $selectedBranch
            ? Shift::query()
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $selectedBranch->id)
                ->where('cashier_id', $user->id)
                ->where('status', 'open')
                ->latest('opened_at')
                ->first()
            : null;
        $settings = TenantSetting::query()->where('tenant_id', $tenantId)->first();

        return view('pos.index', compact('products', 'categories', 'paymentMethods', 'customers', 'branches', 'selectedBranch', 'diningTables', 'activeShift', 'settings'));
    }

    public function checkout(CheckoutRequest $request, POSCheckoutService $checkoutService)
    {
        $order = $checkoutService->checkout($request->user(), $request->validated());

        return response()->json([
            'message' => 'Transaksi berhasil disimpan.',
            'order' => $order,
            'receipt_url' => route('orders.show', $order['id']),
        ]);
    }
}
