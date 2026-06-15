<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiningTableController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OperationalExpenseController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\PlatformAppSettingController;
use App\Http\Controllers\PlatformRolePermissionController;
use App\Http\Controllers\PlatformRecycleBinController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\RegisterTenantController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantSettingController;
use App\Http\Controllers\TableOrderController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::get('/menu/{tenant:slug}/table/{diningTable:public_token}', [TableOrderController::class, 'show'])->name('public.table-order.show');
Route::post('/menu/{tenant:slug}/table/{diningTable:public_token}', [TableOrderController::class, 'store'])->name('public.table-order.store');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::post('/login/passkey/options', [PasskeyController::class, 'loginOptions'])->name('passkeys.login.options');
    Route::post('/login/passkey/verify', [PasskeyController::class, 'loginVerify'])->name('passkeys.login.verify');
    Route::get('/register', [RegisterTenantController::class, 'create'])->name('register');
    Route::post('/register', [RegisterTenantController::class, 'store'])->name('register.store');
});

Route::middleware(['auth', 'tenant.context', 'tenant.active', 'tenant.subscription'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pos', [PosController::class, 'index'])->middleware('permission:pos.access')->name('pos.index');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->middleware('permission:pos.access')->name('pos.checkout');
    Route::get('/kitchen', [KitchenController::class, 'index'])->middleware('permission:kitchen.access')->name('kitchen.index');
    Route::get('/kitchen/orders/feed', [KitchenController::class, 'feed'])->middleware('permission:kitchen.access')->name('kitchen.orders.feed');
    Route::patch('/kitchen/orders/{order}', [KitchenController::class, 'updateStatus'])->middleware('permission:kitchen.access')->name('kitchen.orders.update-status');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->middleware('permission.any:pos.access,kitchen.access')->name('orders.show');
    Route::post('/orders/{order}/mark-paid', [OrderController::class, 'markPaid'])->middleware('permission:pos.access')->name('orders.mark-paid');
    Route::get('/shifts', [ShiftController::class, 'index'])->middleware('permission:pos.access')->name('shifts.index');
    Route::post('/shifts/open', [ShiftController::class, 'open'])->middleware('permission:pos.access')->name('shifts.open');
    Route::post('/shifts/{shift}/close', [ShiftController::class, 'close'])->middleware('permission:pos.access')->name('shifts.close');
    Route::get('/inventory', [InventoryController::class, 'index'])->middleware('permission:stocks.manage')->name('inventory.index');
    Route::post('/inventory/adjust', [InventoryController::class, 'adjust'])->middleware('permission:stocks.manage')->name('inventory.adjust');
    Route::get('/customers', [CustomerController::class, 'index'])->middleware('permission:products.manage')->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->middleware('permission:products.manage')->name('customers.store');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->middleware('permission:products.manage')->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->middleware('permission:products.manage')->name('customers.destroy');
    Route::get('/promotions', [PromotionController::class, 'index'])->middleware('permission:products.manage')->name('promotions.index');
    Route::post('/promotions', [PromotionController::class, 'store'])->middleware('permission:products.manage')->name('promotions.store');
    Route::put('/promotions/{promotion}', [PromotionController::class, 'update'])->middleware('permission:products.manage')->name('promotions.update');
    Route::delete('/promotions/{promotion}', [PromotionController::class, 'destroy'])->middleware('permission:products.manage')->name('promotions.destroy');
    Route::get('/reports/sales', [ReportController::class, 'sales'])->middleware('permission:reports.read')->name('reports.sales');
    Route::get('/reports/sales/export', [ReportController::class, 'exportSales'])->middleware('permission:reports.read')->name('reports.sales.export');
    Route::get('/reports/products', [ReportController::class, 'products'])->middleware('permission:reports.read')->name('reports.products');
    Route::get('/reports/products/export', [ReportController::class, 'exportProducts'])->middleware('permission:reports.read')->name('reports.products.export');
    Route::get('/reports/stock-movements', [ReportController::class, 'stockMovements'])->middleware('permission:reports.read')->name('reports.stock-movements');
    Route::get('/reports/stock-movements/export', [ReportController::class, 'exportStockMovements'])->middleware('permission:reports.read')->name('reports.stock-movements.export');
    Route::get('/reports/accounting', [ReportController::class, 'accounting'])->middleware('permission:reports.read')->name('reports.accounting');
    Route::get('/reports/accounting/export', [ReportController::class, 'exportAccounting'])->middleware('permission:reports.read')->name('reports.accounting.export');
    Route::get('/expenses', [OperationalExpenseController::class, 'index'])->middleware('permission:finance.manage')->name('expenses.index');
    Route::post('/expenses', [OperationalExpenseController::class, 'store'])->middleware('permission:finance.manage')->name('expenses.store');
    Route::put('/expenses/{expense}', [OperationalExpenseController::class, 'update'])->middleware('permission:finance.manage')->name('expenses.update');
    Route::delete('/expenses/{expense}', [OperationalExpenseController::class, 'destroy'])->middleware('permission:finance.manage')->name('expenses.destroy');
    Route::get('/settings', [TenantSettingController::class, 'edit'])->middleware('permission:settings.manage')->name('settings.edit');
    Route::put('/settings', [TenantSettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');
    Route::get('/users', [UserManagementController::class, 'index'])->middleware('permission:users.manage')->name('users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->middleware('permission:users.manage')->name('users.store');
    Route::put('/users/{managedUser}', [UserManagementController::class, 'update'])->middleware('permission:users.manage')->name('users.update');
    Route::delete('/users/{managedUser}', [UserManagementController::class, 'destroy'])->middleware('permission:users.manage')->name('users.destroy');
    Route::patch('/users/{managedUser}/restore', [UserManagementController::class, 'restore'])->middleware('permission:users.manage')->name('users.restore');
    Route::get('/branches', [BranchController::class, 'index'])->middleware('permission:branches.manage')->name('branches.index');
    Route::get('/branches/create', [BranchController::class, 'create'])->middleware('permission:branches.manage')->name('branches.create');
    Route::post('/branches', [BranchController::class, 'store'])->middleware('permission:branches.manage')->name('branches.store');
    Route::get('/branches/{branch}/edit', [BranchController::class, 'edit'])->middleware('permission:branches.manage')->name('branches.edit');
    Route::put('/branches/{branch}', [BranchController::class, 'update'])->middleware('permission:branches.manage')->name('branches.update');
    Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->middleware('permission:branches.manage')->name('branches.destroy');
    Route::get('/dining-tables', [DiningTableController::class, 'index'])->middleware('permission:branches.manage')->name('dining-tables.index');
    Route::post('/dining-tables', [DiningTableController::class, 'store'])->middleware('permission:branches.manage')->name('dining-tables.store');
    Route::get('/dining-tables/{diningTable}/barcode', [DiningTableController::class, 'barcode'])->middleware('permission:branches.manage')->name('dining-tables.barcode');
    Route::post('/dining-tables/{diningTable}/open-session', [DiningTableController::class, 'openSession'])->middleware('permission:branches.manage')->name('dining-tables.open-session');
    Route::post('/dining-tables/{diningTable}/close-session', [DiningTableController::class, 'closeSession'])->middleware('permission:branches.manage')->name('dining-tables.close-session');
    Route::put('/dining-tables/{diningTable}', [DiningTableController::class, 'update'])->middleware('permission:branches.manage')->name('dining-tables.update');
    Route::delete('/dining-tables/{diningTable}', [DiningTableController::class, 'destroy'])->middleware('permission:branches.manage')->name('dining-tables.destroy');

    Route::get('/products', [ProductController::class, 'index'])->middleware('permission:products.manage')->name('products.index');
    Route::get('/products/non-package', [ProductController::class, 'nonPackage'])->middleware('permission:products.manage')->name('products.non-package');
    Route::get('/products/package', [ProductController::class, 'package'])->middleware('permission:products.manage')->name('products.package');
    Route::get('/products/create', [ProductController::class, 'create'])->middleware('permission:products.manage')->name('products.create');
    Route::get('/products/barcodes/print', [ProductController::class, 'printBarcodes'])->middleware('permission:products.manage')->name('products.barcodes.print');
    Route::post('/products', [ProductController::class, 'store'])->middleware('permission:products.manage')->name('products.store');
    Route::get('/products/{product}/barcode', [ProductController::class, 'barcode'])->middleware('permission:products.manage')->name('products.barcode');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:products.manage')->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->middleware('permission:products.manage')->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->middleware('permission:products.manage')->name('products.destroy');

    Route::get('/categories', [CategoryController::class, 'index'])->middleware('permission:products.manage')->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->middleware('permission:products.manage')->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->middleware('permission:products.manage')->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->middleware('permission:products.manage')->name('categories.destroy');

    Route::get('/units', [UnitController::class, 'index'])->middleware('permission:products.manage')->name('units.index');
    Route::post('/units', [UnitController::class, 'store'])->middleware('permission:products.manage')->name('units.store');
    Route::put('/units/{unit}', [UnitController::class, 'update'])->middleware('permission:products.manage')->name('units.update');
    Route::delete('/units/{unit}', [UnitController::class, 'destroy'])->middleware('permission:products.manage')->name('units.destroy');
    Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->middleware('permission:finance.manage')->name('payment-methods.index');
    Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->middleware('permission:finance.manage')->name('payment-methods.store');
    Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->middleware('permission:finance.manage')->name('payment-methods.update');
    Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->middleware('permission:finance.manage')->name('payment-methods.destroy');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth'])->group(function (): void {
    Route::get('/passkeys', [PasskeyController::class, 'index'])->name('passkeys.index');
    Route::post('/passkeys/register/options', [PasskeyController::class, 'registerOptions'])->name('passkeys.register.options');
    Route::post('/passkeys/register/verify', [PasskeyController::class, 'registerVerify'])->name('passkeys.register.verify');
    Route::delete('/passkeys/{passkey}', [PasskeyController::class, 'destroy'])->name('passkeys.destroy');

    Route::get('/tenants', [TenantController::class, 'index'])->middleware('permission:tenants.manage')->name('tenants.index');
    Route::get('/tenants/create', [TenantController::class, 'create'])->middleware('permission:tenants.manage')->name('tenants.create');
    Route::post('/tenants', [TenantController::class, 'store'])->middleware('permission:tenants.manage')->name('tenants.store');
    Route::patch('/tenants/{tenant}/toggle-status', [TenantController::class, 'toggleStatus'])->middleware('permission:tenants.manage')->name('tenants.toggle-status');
});

// Route sementara untuk jalankan migrasi di hosting (cPanel)
Route::get('/run-migrations', function() {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        return 'Migrasi Berhasil!<br><pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
    } catch (\Exception $e) {
        return 'Migrasi Gagal: ' . $e->getMessage();
    }
});

Route::middleware(['auth'])->group(function (): void {
    Route::get('/platform/permissions', [PlatformRolePermissionController::class, 'index'])->middleware('permission:permissions.manage')->name('platform.permissions.index');
    Route::put('/platform/permissions/{role}', [PlatformRolePermissionController::class, 'update'])->middleware('permission:permissions.manage')->name('platform.permissions.update');
    Route::get('/platform/app-settings', [PlatformAppSettingController::class, 'edit'])->middleware('permission:app-settings.manage')->name('platform.app-settings.edit');
    Route::put('/platform/app-settings', [PlatformAppSettingController::class, 'update'])->middleware('permission:app-settings.manage')->name('platform.app-settings.update');
    Route::get('/platform/activity-logs', [ActivityLogController::class, 'index'])->middleware('permission:activity-logs.read')->name('platform.activity-logs.index');
    Route::get('/platform/recycle-bin', [PlatformRecycleBinController::class, 'index'])->middleware('permission:deleted-records.restore')->name('platform.recycle-bin.index');
    Route::patch('/platform/recycle-bin/{type}/{id}/restore', [PlatformRecycleBinController::class, 'restore'])->middleware('permission:deleted-records.restore')->name('platform.recycle-bin.restore');
});
