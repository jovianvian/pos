<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'Akses POS', 'code' => 'pos.access'],
            ['name' => 'Akses Kitchen Display', 'code' => 'kitchen.access'],
            ['name' => 'Kelola Produk', 'code' => 'products.manage'],
            ['name' => 'Kelola Cabang', 'code' => 'branches.manage'],
            ['name' => 'Kelola Stok', 'code' => 'stocks.manage'],
            ['name' => 'Kelola User', 'code' => 'users.manage'],
            ['name' => 'Lihat Laporan', 'code' => 'reports.read'],
            ['name' => 'Kelola Keuangan', 'code' => 'finance.manage'],
            ['name' => 'Kelola Pengaturan Tenant', 'code' => 'settings.manage'],
            ['name' => 'Kelola Tenant', 'code' => 'tenants.manage'],
            ['name' => 'Kelola Permission Role', 'code' => 'permissions.manage'],
            ['name' => 'Kelola App Setting Platform', 'code' => 'app-settings.manage'],
            ['name' => 'Lihat Activity Log', 'code' => 'activity-logs.read'],
            ['name' => 'Restore Data Terhapus', 'code' => 'deleted-records.restore'],
        ];

        foreach ($permissions as $permission) {
            Permission::query()->updateOrCreate(['code' => $permission['code']], $permission);
        }

        Role::query()->updateOrCreate(
            ['tenant_id' => null, 'code' => 'super_admin_saas'],
            ['tenant_id' => null, 'name' => 'Super Admin SaaS', 'code' => 'super_admin_saas', 'is_system' => true]
        );

        $tenantRoles = [
            'owner_tenant' => 'Owner Tenant',
            'admin_branch' => 'Admin Cabang',
            'cashier' => 'Kasir',
            'kitchen_staff' => 'Staff Dapur',
            'inventory_staff' => 'Staff Inventory',
            'viewer' => 'Viewer',
        ];

        $tenantIds = Tenant::query()->pluck('id')->all();
        if (empty($tenantIds)) {
            $tenantIds = [1];
        }

        foreach ($tenantIds as $tenantId) {
            foreach ($tenantRoles as $code => $name) {
                Role::query()->updateOrCreate(
                    ['tenant_id' => $tenantId, 'code' => $code],
                    ['tenant_id' => $tenantId, 'name' => $name, 'code' => $code, 'is_system' => true]
                );
            }
        }

        $allPermissionIds = Permission::query()->pluck('id')->all();

        $superAdmin = Role::query()->where('code', 'super_admin_saas')->first();
        $superAdmin?->permissions()->sync($allPermissionIds);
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

        foreach ($tenantIds as $tenantId) {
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
}
