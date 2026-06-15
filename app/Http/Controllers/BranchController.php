<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Shift;
use App\Models\Stock;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContextService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index(TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->latest()
            ->paginate(15);

        return view('branches.index', compact('branches'));
    }

    public function create()
    {
        return view('branches.create');
    }

    public function store(
        Request $request,
        TenantContextService $tenantContextService,
        SubscriptionLimitService $subscriptionLimitService
    ) {
        $tenantId = (int) $tenantContextService->getTenantId();
        $subscriptionLimitService->assertCanCreateBranch($tenantId);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('branches')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['tenant_id'] = $tenantId;
        $data['is_active'] = $request->boolean('is_active', true);
        Branch::query()->create($data);

        return redirect()->route('branches.index')->with('success', 'Cabang berhasil dibuat.');
    }

    public function edit(Branch $branch, TenantContextService $tenantContextService)
    {
        $this->assertBranchTenant($branch, (int) $tenantContextService->getTenantId());

        return view('branches.edit', compact('branch'));
    }

    public function update(Request $request, Branch $branch, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertBranchTenant($branch, $tenantId);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('branches')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('deleted_at')
                    ->ignore($branch->id),
            ],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $branch->update($data);

        return redirect()->route('branches.index')->with('success', 'Cabang berhasil diperbarui.');
    }

    public function destroy(Branch $branch, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertBranchTenant($branch, $tenantId);

        $hasOperationalData = Order::query()->where('tenant_id', $tenantId)->where('branch_id', $branch->id)->exists()
            || Shift::query()->where('tenant_id', $tenantId)->where('branch_id', $branch->id)->exists()
            || Stock::query()->where('tenant_id', $tenantId)->where('branch_id', $branch->id)->exists()
            || DiningTable::query()->where('tenant_id', $tenantId)->where('branch_id', $branch->id)->exists();

        if ($hasOperationalData) {
            return back()->withErrors([
                'branch' => 'Cabang sudah memiliki data operasional. Nonaktifkan cabang jika tidak ingin digunakan.',
            ]);
        }

        $branch->delete();

        return back()->with('success', 'Cabang berhasil dihapus.');
    }

    private function assertBranchTenant(Branch $branch, int $tenantId): void
    {
        abort_if((int) $branch->tenant_id !== $tenantId, 404);
    }
}
