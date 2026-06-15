<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Order;
use App\Services\QrCodeService;
use App\Services\TableSessionService;
use App\Services\TenantContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DiningTableController extends Controller
{
    public function index(Request $request, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $branchId = $request->integer('branch_id') ?: null;

        $tables = DiningTable::query()
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->with(['branch', 'activeSession.orders'])
            ->orderBy('branch_id')
            ->orderBy('code')
            ->paginate(20)
            ->withQueryString();

        return view('dining_tables.index', compact('branches', 'tables', 'branchId'));
    }

    public function store(Request $request, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $data = $this->validatedData($request, $tenantId);

        DiningTable::query()->create($data + [
            'tenant_id' => $tenantId,
            'public_token' => $this->generatePublicToken(),
        ]);

        return back()->with('success', 'Meja berhasil ditambahkan.');
    }

    public function update(Request $request, DiningTable $diningTable, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertTableTenant($diningTable, $tenantId);

        $diningTable->update($this->validatedData($request, $tenantId, $diningTable->id));

        return back()->with('success', 'Meja berhasil diperbarui.');
    }

    public function barcode(DiningTable $diningTable, TenantContextService $tenantContextService, QrCodeService $qrCodeService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertTableTenant($diningTable, $tenantId);

        if (empty($diningTable->public_token)) {
            $diningTable->forceFill([
                'public_token' => $this->generatePublicToken(),
            ])->save();
        }

        $table = $diningTable->load(['branch', 'tenant']);
        $tenant = $table->tenant;
        $publicUrl = route('public.table-order.show', [$tenant, $table->public_token]);
        $qrCodeSvg = $qrCodeService->svg($publicUrl);

        return view('dining_tables.barcode', compact('table', 'tenant', 'publicUrl', 'qrCodeSvg'));
    }

    public function openSession(Request $request, DiningTable $diningTable, TenantContextService $tenantContextService, TableSessionService $tableSessionService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertTableTenant($diningTable, $tenantId);

        abort_if(! $diningTable->is_active || $diningTable->status === 'inactive', 422, 'Meja tidak aktif.');

        $data = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $tableSessionService->open(
            $diningTable,
            $request->user(),
            $data['customer_name'] ?? null,
            (int) ($data['guest_count'] ?? 1)
        );

        return back()->with('success', 'Sesi meja berhasil dibuka.');
    }

    public function closeSession(Request $request, DiningTable $diningTable, TenantContextService $tenantContextService, TableSessionService $tableSessionService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertTableTenant($diningTable, $tenantId);

        $activeSession = $diningTable->activeSession()->first();
        if (! $activeSession) {
            $diningTable->update(['status' => 'available']);
            return back()->with('success', 'Meja sudah kosong.');
        }

        $hasOpenOrders = Order::query()
            ->where('tenant_id', $tenantId)
            ->where('table_session_id', $activeSession->id)
            ->whereIn('status', ['pending', 'partially_paid'])
            ->exists();

        if ($hasOpenOrders) {
            return back()->withErrors(['table' => 'Masih ada order meja yang belum lunas.']);
        }

        $tableSessionService->closeIfClear($diningTable, $request->user());

        return back()->with('success', 'Sesi meja berhasil ditutup.');
    }

    public function destroy(DiningTable $diningTable, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertTableTenant($diningTable, $tenantId);

        if ($diningTable->status === 'occupied') {
            return back()->withErrors(['table' => 'Meja sedang terpakai dan tidak bisa dihapus.']);
        }

        $hasOrders = Order::query()
            ->where('tenant_id', $tenantId)
            ->where('dining_table_id', $diningTable->id)
            ->exists();

        if ($hasOrders) {
            return back()->withErrors([
                'table' => 'Meja sudah punya histori order. Nonaktifkan meja jika tidak ingin dipakai.',
            ]);
        }

        $diningTable->delete();

        return back()->with('success', 'Meja berhasil dihapus.');
    }

    private function validatedData(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        $branchId = (int) $request->input('branch_id');

        $request->validate([
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
        ]);

        return $request->validate([
            'branch_id' => ['required', 'integer'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('dining_tables')
                    ->where('tenant_id', $tenantId)
                    ->where('branch_id', $branchId)
                    ->ignore($ignoreId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:999'],
            'status' => ['required', Rule::in(['available', 'occupied', 'reserved', 'inactive'])],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    private function assertTableTenant(DiningTable $diningTable, int $tenantId): void
    {
        abort_if((int) $diningTable->tenant_id !== $tenantId, 404);
    }

    private function generatePublicToken(): string
    {
        do {
            $token = Str::upper(Str::random(16));
        } while (DiningTable::query()->where('public_token', $token)->exists());

        return $token;
    }
}
