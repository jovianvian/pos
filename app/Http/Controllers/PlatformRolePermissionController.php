<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;

class PlatformRolePermissionController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->integer('tenant_id') ?: null;
        $roles = Role::query()
            ->with('permissions')
            ->when($tenantId, fn ($query) => $query->where('tenant_id', $tenantId), fn ($query) => $query->whereNull('tenant_id'))
            ->orderBy('tenant_id')
            ->orderBy('code')
            ->get();

        $permissions = Permission::query()->orderBy('code')->get();

        return view('platform.permissions.index', compact('roles', 'permissions', 'tenantId'));
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role->permissions()->sync($data['permission_ids'] ?? []);

        return back()->with('success', 'Permission role berhasil diperbarui.');
    }
}
