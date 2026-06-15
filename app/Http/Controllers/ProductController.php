<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductModifier;
use App\Models\Unit;
use App\Services\BarcodeService;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request, TenantContextService $tenantContextService)
    {
        return $this->renderIndex($request, (string) $request->query('type', 'all'), (int) $tenantContextService->getTenantId());
    }

    public function nonPackage(Request $request, TenantContextService $tenantContextService)
    {
        return $this->renderIndex($request, 'regular', (int) $tenantContextService->getTenantId());
    }

    public function package(Request $request, TenantContextService $tenantContextService)
    {
        return $this->renderIndex($request, 'bundle', (int) $tenantContextService->getTenantId());
    }

    public function create(TenantContextService $tenantContextService)
    {
        return view('products.create', $this->formData((int) $tenantContextService->getTenantId()));
    }

    public function store(
        Request $request,
        TenantContextService $tenantContextService,
        SubscriptionLimitService $subscriptionLimitService
    ) {
        $tenantId = (int) $tenantContextService->getTenantId();
        $subscriptionLimitService->assertCanCreateProduct($tenantId);

        $data = $this->validatedProductData($request, $tenantId);

        DB::transaction(function () use ($data, $request, $tenantId): void {
            $product = Product::query()->create($this->normalizedProductData($data, $request, $tenantId));
            $this->syncBundleItems($product, $request, $tenantId);
            $this->syncModifiers($product, $request, $tenantId);
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil dibuat.');
    }

    public function edit(Product $product, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertProductBelongsToTenant($product, $tenantId);

        $product->load('bundleItems.componentProduct', 'modifiers');

        return view('products.edit', array_merge(
            $this->formData($tenantId, $product->id),
            ['product' => $product]
        ));
    }

    public function update(Request $request, Product $product, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertProductBelongsToTenant($product, $tenantId);

        $data = $this->validatedProductData($request, $tenantId, $product->id);

        DB::transaction(function () use ($product, $data, $request, $tenantId): void {
            $product->update($this->normalizedProductData($data, $request, $tenantId));
            $this->syncBundleItems($product, $request, $tenantId);
            $this->syncModifiers($product, $request, $tenantId);
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertProductBelongsToTenant($product, $tenantId);

        if ($product->isBundle()) {
            $product->bundleItems()->delete();
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }

    public function barcode(Product $product, TenantContextService $tenantContextService, BarcodeService $barcodeService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertProductBelongsToTenant($product, $tenantId);
        abort_if(blank($product->barcode), 404, 'Produk ini belum memiliki barcode.');

        return view('products.barcodes', [
            'products' => collect([$product]),
            'barcodeService' => $barcodeService,
            'title' => 'Cetak Barcode Produk',
        ]);
    }

    public function printBarcodes(Request $request, TenantContextService $tenantContextService, BarcodeService $barcodeService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $ids = collect($request->query('ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();

        $products = Product::query()
            ->where('tenant_id', $tenantId)
            ->whereNotNull('barcode')
            ->where('barcode', '!=', '')
            ->when($ids !== [], fn ($query) => $query->whereIn('id', $ids))
            ->orderBy('name')
            ->get();

        return view('products.barcodes', [
            'products' => $products,
            'barcodeService' => $barcodeService,
            'title' => $ids === [] ? 'Cetak Semua Barcode Produk' : 'Cetak Barcode Produk Terpilih',
        ]);
    }

    private function renderIndex(Request $request, string $type, int $tenantId)
    {
        $keyword = trim((string) $request->query('q'));
        $categoryId = $request->query('category_id');
        $type = in_array($type, ['all', 'regular', 'bundle'], true) ? $type : 'all';

        $products = Product::query()
            ->with(['category', 'unit', 'bundleItems.componentProduct', 'modifiers'])
            ->where('tenant_id', $tenantId)
            ->when($type === 'regular', fn ($q) => $q->where('product_type', '!=', 'bundle'))
            ->when($type === 'bundle', fn ($q) => $q->where('product_type', 'bundle'))
            ->when($keyword !== '', function ($q) use ($keyword) {
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('name', 'like', "%{$keyword}%")
                        ->orWhere('sku', 'like', "%{$keyword}%")
                        ->orWhere('barcode', 'like', "%{$keyword}%");
                });
            })
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('products.index', array_merge(
            compact('products', 'categories', 'keyword', 'categoryId', 'type'),
            $this->formData($tenantId)
        ));
    }

    private function formData(int $tenantId, ?int $excludeProductId = null): array
    {
        $componentProducts = Product::query()
            ->where('tenant_id', $tenantId)
            ->where('product_type', '!=', 'bundle')
            ->when($excludeProductId, fn ($q) => $q->where('id', '!=', $excludeProductId))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return [
            'categories' => Category::query()->where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::query()->where('tenant_id', $tenantId)->where('is_active', true)->orderBy('name')->get(),
            'componentProducts' => $componentProducts,
        ];
    }

    private function validatedProductData(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($ignoreId)->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->ignore($ignoreId)->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'description' => ['nullable', 'string'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'product_type' => ['required', 'in:physical,service,bundle'],
            'track_stock' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'bundle_items' => ['nullable', 'array'],
            'bundle_items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'bundle_items.*.qty' => ['nullable', 'numeric', 'min:0.01'],
            'modifiers' => ['nullable', 'array'],
            'modifiers.*.id' => ['nullable', 'integer', Rule::exists('product_modifiers', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'modifiers.*.name' => ['nullable', 'string', 'max:120'],
            'modifiers.*.price_delta' => ['nullable', 'numeric', 'min:0'],
            'modifiers.*.cost_delta' => ['nullable', 'numeric', 'min:0'],
            'modifiers.*.is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function normalizedProductData(array $data, Request $request, int $tenantId): array
    {
        $data['tenant_id'] = $tenantId;
        $data['track_stock'] = $data['product_type'] === 'bundle'
            ? false
            : $request->boolean('track_stock', true);
        $data['is_active'] = $request->boolean('is_active', true);

        unset($data['bundle_items']);
        unset($data['modifiers']);

        return $data;
    }

    private function syncBundleItems(Product $product, Request $request, int $tenantId): void
    {
        $product->bundleItems()->delete();

        if (!$product->isBundle()) {
            return;
        }

        $items = collect($request->input('bundle_items', []))
            ->filter(fn ($item) => !empty($item['product_id']) && (float) ($item['qty'] ?? 0) > 0)
            ->groupBy('product_id')
            ->map(fn ($group) => [
                'product_id' => (int) $group->first()['product_id'],
                'qty' => $group->sum(fn ($item) => (float) $item['qty']),
            ])
            ->values();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages([
                'bundle_items' => 'Produk paket wajib memiliki minimal satu isi paket.',
            ]);
        }

        $componentIds = $items->pluck('product_id')->all();
        $validComponentCount = Product::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $componentIds)
            ->where('product_type', '!=', 'bundle')
            ->whereNull('deleted_at')
            ->count();

        if ($validComponentCount !== count($componentIds)) {
            throw ValidationException::withMessages([
                'bundle_items' => 'Isi paket hanya boleh memakai produk non paket yang valid.',
            ]);
        }

        foreach ($items as $item) {
            if ((int) $item['product_id'] === (int) $product->id) {
                throw ValidationException::withMessages([
                    'bundle_items' => 'Produk paket tidak boleh berisi dirinya sendiri.',
                ]);
            }

            $product->bundleItems()->create([
                'tenant_id' => $tenantId,
                'component_product_id' => $item['product_id'],
                'qty' => $item['qty'],
            ]);
        }
    }

    private function syncModifiers(Product $product, Request $request, int $tenantId): void
    {
        $rows = collect($request->input('modifiers', []))
            ->map(fn ($row) => [
                'id' => !empty($row['id']) ? (int) $row['id'] : null,
                'name' => trim((string) ($row['name'] ?? '')),
                'price_delta' => (float) ($row['price_delta'] ?? 0),
                'cost_delta' => (float) ($row['cost_delta'] ?? 0),
                'is_active' => array_key_exists('is_active', $row) ? (bool) $row['is_active'] : true,
            ])
            ->filter(fn ($row) => $row['name'] !== '')
            ->values();

        $keptIds = [];

        foreach ($rows as $row) {
            if ($row['id']) {
                $modifier = ProductModifier::query()
                    ->whereKey($row['id'])
                    ->where('tenant_id', $tenantId)
                    ->where('product_id', $product->id)
                    ->firstOrFail();

                $modifier->update([
                    'name' => $row['name'],
                    'price_delta' => $row['price_delta'],
                    'cost_delta' => $row['cost_delta'],
                    'is_active' => $row['is_active'],
                ]);
            } else {
                $modifier = ProductModifier::query()->create([
                    'tenant_id' => $tenantId,
                    'product_id' => $product->id,
                    'name' => $row['name'],
                    'price_delta' => $row['price_delta'],
                    'cost_delta' => $row['cost_delta'],
                    'is_active' => $row['is_active'],
                ]);
            }

            $keptIds[] = $modifier->id;
        }

        $product->modifiers()
            ->whereNotIn('id', $keptIds ?: [0])
            ->delete();
    }

    private function assertProductBelongsToTenant(Product $product, int $tenantId): void
    {
        abort_unless((int) $product->tenant_id === $tenantId, 404);
    }
}
