<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\TenantContextService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $categories = Category::query()
            ->where('tenant_id', $tenantId)
            ->latest()
            ->paginate(20);

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Category::query()->create([
            'tenant_id' => $tenantId,
            'name' => $data['name'],
            'slug' => str($data['name'])->slug(),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertCategoryTenant($category, $tenantId);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('deleted_at')
                    ->ignore($category->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => $data['name'],
            'slug' => str($data['name'])->slug(),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertCategoryTenant($category, $tenantId);

        $usedByProducts = Product::query()
            ->where('tenant_id', $tenantId)
            ->where('category_id', $category->id)
            ->exists();

        if ($usedByProducts) {
            return back()->withErrors([
                'category' => 'Kategori masih dipakai produk. Nonaktifkan kategori jika tidak ingin digunakan.',
            ]);
        }

        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    private function assertCategoryTenant(Category $category, int $tenantId): void
    {
        abort_if((int) $category->tenant_id !== $tenantId, 404);
    }
}
