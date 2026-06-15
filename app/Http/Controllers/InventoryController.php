<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;
        $branchId = $request->integer('branch_id') ?: $user->branch_id;

        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->when($user->branch_id, fn ($query) => $query->whereKey($user->branch_id))
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->where('tenant_id', $tenantId)
            ->where('track_stock', true)
            ->orderBy('name')
            ->get();

        $stocks = Stock::query()
            ->with(['branch', 'product'])
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->orderBy('branch_id')
            ->orderBy('product_id')
            ->paginate(20)
            ->withQueryString();

        $movements = StockMovement::query()
            ->with(['branch', 'product', 'creator'])
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->latest()
            ->limit(20)
            ->get();

        return view('inventory.index', compact('branches', 'products', 'stocks', 'movements', 'branchId'));
    }

    public function adjust(Request $request)
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $data = $request->validate([
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)],
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'movement_type' => ['required', Rule::in(['opening_stock', 'purchase', 'adjustment_in', 'adjustment_out', 'damaged', 'other'])],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'min_qty' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        abort_unless(empty($user->branch_id) || (int) $user->branch_id === (int) $data['branch_id'], 403);

        $product = Product::query()
            ->where('tenant_id', $tenantId)
            ->whereKey($data['product_id'])
            ->where('track_stock', true)
            ->firstOrFail();

        DB::transaction(function () use ($data, $tenantId, $user, $product): void {
            Stock::query()->firstOrCreate([
                'tenant_id' => $tenantId,
                'branch_id' => $data['branch_id'],
                'product_id' => $product->id,
                'product_variant_id' => null,
            ], [
                'qty' => 0,
                'min_qty' => $data['min_qty'] ?? 0,
            ]);

            $stock = Stock::query()
                ->where('tenant_id', $tenantId)
                ->where('branch_id', $data['branch_id'])
                ->where('product_id', $product->id)
                ->whereNull('product_variant_id')
                ->lockForUpdate()
                ->firstOrFail();

            $before = (float) $stock->qty;
            $signedQty = in_array($data['movement_type'], ['adjustment_out', 'damaged'], true)
                ? -1 * (float) $data['qty']
                : (float) $data['qty'];
            $after = $before + $signedQty;

            abort_if($after < 0, 422, "Stok {$product->name} tidak boleh minus.");

            $stock->update([
                'qty' => $after,
                'min_qty' => $data['min_qty'] ?? $stock->min_qty,
            ]);

            StockMovement::query()->create([
                'tenant_id' => $tenantId,
                'branch_id' => $data['branch_id'],
                'product_id' => $product->id,
                'product_variant_id' => null,
                'movement_type' => $data['movement_type'],
                'qty' => $signedQty,
                'stock_before' => $before,
                'stock_after' => $after,
                'reference_type' => 'manual',
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
            ]);
        });

        return back()->with('success', 'Stok berhasil diperbarui.');
    }
}
