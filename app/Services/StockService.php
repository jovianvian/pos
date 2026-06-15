<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;

class StockService
{
    public function deductForSale(
        Product $product,
        float $qty,
        int $branchId,
        int $orderId,
        User $cashier,
        bool $allowNegativeStock
    ): void {
        if ($product->isBundle()) {
            $product->loadMissing('bundleItems.componentProduct');

            foreach ($product->bundleItems as $bundleItem) {
                $component = $bundleItem->componentProduct;
                if (!$component || !$component->is_active || (int) $component->tenant_id !== (int) $product->tenant_id) {
                    abort(422, "Isi paket {$product->name} sudah tidak aktif.");
                }

                $this->deductSingleProduct(
                    $component,
                    $qty * (float) $bundleItem->qty,
                    $branchId,
                    $orderId,
                    $cashier,
                    $allowNegativeStock
                );
            }

            return;
        }

        $this->deductSingleProduct($product, $qty, $branchId, $orderId, $cashier, $allowNegativeStock);
    }

    private function deductSingleProduct(
        Product $product,
        float $qty,
        int $branchId,
        int $orderId,
        User $cashier,
        bool $allowNegativeStock
    ): void {
        if (!$product->track_stock) {
            return;
        }

        $stock = Stock::query()
            ->where('tenant_id', $cashier->tenant_id)
            ->where('branch_id', $branchId)
            ->where('product_id', $product->id)
            ->whereNull('product_variant_id')
            ->lockForUpdate()
            ->first();

        if (!$stock) {
            Stock::query()->firstOrCreate([
                'tenant_id' => $cashier->tenant_id,
                'branch_id' => $branchId,
                'product_id' => $product->id,
                'product_variant_id' => null,
            ], [
                'qty' => 0,
                'min_qty' => 0,
            ]);

            $stock = Stock::query()
                ->where('tenant_id', $cashier->tenant_id)
                ->where('branch_id', $branchId)
                ->where('product_id', $product->id)
                ->whereNull('product_variant_id')
                ->lockForUpdate()
                ->firstOrFail();
        }

        $before = (float) $stock->qty;
        $after = $before - $qty;
        if (!$allowNegativeStock && $after < 0) {
            abort(422, "Stok {$product->name} tidak cukup.");
        }

        $stock->update(['qty' => $after]);

        StockMovement::query()->create([
            'tenant_id' => $cashier->tenant_id,
            'branch_id' => $branchId,
            'product_id' => $product->id,
            'movement_type' => 'sale',
            'qty' => -1 * $qty,
            'stock_before' => $before,
            'stock_after' => $after,
            'reference_type' => 'order',
            'reference_id' => $orderId,
            'created_by' => $cashier->id,
        ]);
    }
}
