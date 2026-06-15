<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->user()->tenant_id;
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $users = User::query()
            ->with(['branch', 'roles'])
            ->where('tenant_id', $tenantId)
            ->when($status === 'deleted', fn ($query) => $query->onlyTrashed())
            ->when($search, fn ($query) => $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $roles = Role::query()
            ->where('tenant_id', $tenantId)
            ->where('code', '!=', 'super_admin_saas')
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users', 'branches', 'roles', 'search', 'status'));
    }

    public function store(Request $request, SubscriptionLimitService $subscriptionLimitService)
    {
        $tenantId = $request->user()->tenant_id;
        $subscriptionLimitService->assertCanCreateUser($tenantId);

        $data = $this->validatedData($request);
        $roleIds = $this->validRoleIds($request, $tenantId);

        $user = User::query()->create($data);
        $user->roles()->sync($roleIds);

        return back()->with('success', 'User berhasil dibuat.');
    }

    public function update(Request $request, User $managedUser)
    {
        $tenantId = $request->user()->tenant_id;
        abort_unless((int) $managedUser->tenant_id === (int) $tenantId, 404);

        $data = $this->validatedData($request, $managedUser->id, true);
        $roleIds = $this->validRoleIds($request, $tenantId);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $managedUser->update($data);
        $managedUser->roles()->sync($roleIds);

        return back()->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(Request $request, User $managedUser)
    {
        $tenantId = $request->user()->tenant_id;
        abort_unless((int) $managedUser->tenant_id === (int) $tenantId, 404);
        abort_if((int) $managedUser->id === (int) $request->user()->id, 422, 'Tidak bisa menghapus akun sendiri.');

        $managedUser->delete();

        return back()->with('success', 'User berhasil dinonaktifkan.');
    }

    public function restore(Request $request, int $managedUser)
    {
        $tenantId = $request->user()->tenant_id;

        $user = User::withTrashed()
            ->where('tenant_id', $tenantId)
            ->whereKey($managedUser)
            ->firstOrFail();

        abort_unless($user->trashed(), 422, 'User ini tidak sedang terhapus.');

        $user->restore();
        $user->update(['is_active' => true]);

        return back()->with('success', 'User berhasil dipulihkan.');
    }

    private function validatedData(Request $request, ?int $ignoreId = null, bool $isUpdate = false): array
    {
        $tenantId = $request->user()->tenant_id;

        $data = $request->validate([
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('tenant_id', $tenantId)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer'],
        ]);

        $data['tenant_id'] = $tenantId;
        $data['is_active'] = $request->boolean('is_active', true);
        unset($data['role_ids']);

        return $data;
    }

    private function validRoleIds(Request $request, int $tenantId): array
    {
        $roleIds = Role::query()
            ->where('tenant_id', $tenantId)
            ->where('code', '!=', 'super_admin_saas')
            ->whereIn('id', $request->input('role_ids', []))
            ->pluck('id')
            ->all();

        abort_if(empty($roleIds), 422, 'Pilih minimal satu role valid.');

        return $roleIds;
    }
}
