<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\TenantSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantController extends Controller
{
    public function index()
    {
        $tenants = Tenant::query()
            ->with(['settings'])
            ->latest()
            ->paginate(15);

        return view('tenants.index', compact('tenants'));
    }

    public function create()
    {
        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('price_monthly')
            ->get();

        return view('tenants.create', compact('plans'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:tenants,slug'],
            'business_email' => ['nullable', 'email', 'max:255'],
            'business_phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'timezone' => ['required', 'string', 'max:100'],
            'currency' => ['required', 'string', 'max:10'],
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $planId = (int) $data['subscription_plan_id'];
        unset($data['subscription_plan_id']);

        DB::transaction(function () use ($data, $planId): void {
            $tenant = Tenant::query()->create($data);

            TenantSetting::query()->create([
                'tenant_id' => $tenant->id,
                'invoice_prefix' => 'INV',
                'invoice_padding' => 6,
            ]);

            TenantSubscription::query()->create([
                'tenant_id' => $tenant->id,
                'subscription_plan_id' => $planId,
                'starts_at' => now()->toDateString(),
                'expires_at' => null,
                'status' => 'active',
            ]);

            $this->createTenantRoles($tenant->id);
        });

        return redirect()->route('tenants.index')->with('success', 'Tenant berhasil dibuat.');
    }

    public function toggleStatus(Tenant $tenant)
    {
        $tenant->update(['is_active' => ! $tenant->is_active]);

        return back()->with('success', 'Status tenant berhasil diperbarui.');
    }

    private function createTenantRoles(int $tenantId): void
    {
        $roles = [
            'owner_tenant' => 'Owner Tenant',
            'admin_branch' => 'Admin Cabang',
            'cashier' => 'Kasir',
            'kitchen_staff' => 'Staff Dapur',
            'inventory_staff' => 'Staff Inventory',
            'viewer' => 'Viewer',
        ];

        foreach ($roles as $code => $name) {
            Role::query()->firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => $code],
                ['name' => $name, 'is_system' => true]
            );
        }

        $tenantPermissionIds = Permission::query()->whereIn('code', [
            'pos.access',
            'kitchen.access',
            'products.manage',
            'branches.manage',
            'stocks.manage',
            'users.manage',
            'reports.read',
            'finance.manage',
            'settings.manage',
        ])->pluck('id')->all();

        Role::query()->where('tenant_id', $tenantId)->where('code', 'owner_tenant')->first()
            ?->permissions()->sync($tenantPermissionIds);

        Role::query()->where('tenant_id', $tenantId)->where('code', 'admin_branch')->first()
            ?->permissions()->sync(Permission::query()->whereIn('code', [
                'pos.access', 'kitchen.access', 'products.manage', 'branches.manage', 'stocks.manage', 'reports.read', 'finance.manage', 'settings.manage',
            ])->pluck('id')->all());

        Role::query()->where('tenant_id', $tenantId)->where('code', 'cashier')->first()
            ?->permissions()->sync(Permission::query()->whereIn('code', ['pos.access'])->pluck('id')->all());

        Role::query()->where('tenant_id', $tenantId)->where('code', 'kitchen_staff')->first()
            ?->permissions()->sync(Permission::query()->whereIn('code', ['kitchen.access'])->pluck('id')->all());

        Role::query()->where('tenant_id', $tenantId)->where('code', 'inventory_staff')->first()
            ?->permissions()->sync(Permission::query()->whereIn('code', ['products.manage', 'stocks.manage'])->pluck('id')->all());

        Role::query()->where('tenant_id', $tenantId)->where('code', 'viewer')->first()
            ?->permissions()->sync(Permission::query()->whereIn('code', ['reports.read'])->pluck('id')->all());
    }
}
