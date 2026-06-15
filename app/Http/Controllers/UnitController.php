<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Unit;
use App\Services\TenantContextService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    public function index(TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $units = Unit::query()
            ->where('tenant_id', $tenantId)
            ->latest()
            ->paginate(20);

        return view('units.index', compact('units'));
    }

    public function store(Request $request, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('units')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
            'symbol' => [
                'required',
                'string',
                'max:20',
                Rule::unique('units')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Unit::query()->create([
            'tenant_id' => $tenantId,
            'name' => $data['name'],
            'symbol' => $data['symbol'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Unit berhasil ditambahkan.');
    }

    public function update(Request $request, Unit $unit, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertUnitTenant($unit, $tenantId);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('units')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('deleted_at')
                    ->ignore($unit->id),
            ],
            'symbol' => [
                'required',
                'string',
                'max:20',
                Rule::unique('units')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('deleted_at')
                    ->ignore($unit->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $unit->update([
            'name' => $data['name'],
            'symbol' => $data['symbol'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Unit berhasil diperbarui.');
    }

    public function destroy(Unit $unit, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertUnitTenant($unit, $tenantId);

        $usedByProducts = Product::query()
            ->where('tenant_id', $tenantId)
            ->where('unit_id', $unit->id)
            ->exists();

        if ($usedByProducts) {
            return back()->withErrors([
                'unit' => 'Unit masih dipakai produk. Nonaktifkan unit jika tidak ingin digunakan.',
            ]);
        }

        $unit->delete();

        return back()->with('success', 'Unit berhasil dihapus.');
    }

    private function assertUnitTenant(Unit $unit, int $tenantId): void
    {
        abort_if((int) $unit->tenant_id !== $tenantId, 404);
    }
}
