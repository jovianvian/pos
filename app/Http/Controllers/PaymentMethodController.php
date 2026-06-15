<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\TenantContextService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentMethodController extends Controller
{
    public function index(TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $paymentMethods = PaymentMethod::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->paginate(20);

        return view('payment_methods.index', compact('paymentMethods'));
    }

    public function store(Request $request, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $data = $this->validatedData($request, $tenantId);

        PaymentMethod::query()->create($data + ['tenant_id' => $tenantId]);

        return back()->with('success', 'Metode pembayaran berhasil ditambahkan.');
    }

    public function update(Request $request, PaymentMethod $paymentMethod, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertPaymentMethodTenant($paymentMethod, $tenantId);

        $paymentMethod->update($this->validatedData($request, $tenantId, $paymentMethod->id));

        return back()->with('success', 'Metode pembayaran berhasil diperbarui.');
    }

    public function destroy(PaymentMethod $paymentMethod, TenantContextService $tenantContextService)
    {
        $tenantId = (int) $tenantContextService->getTenantId();
        $this->assertPaymentMethodTenant($paymentMethod, $tenantId);

        $hasPayments = Payment::query()
            ->where('tenant_id', $tenantId)
            ->where('payment_method_id', $paymentMethod->id)
            ->exists();

        if ($hasPayments) {
            return back()->withErrors([
                'payment_method' => 'Metode pembayaran sudah dipakai transaksi. Nonaktifkan jika tidak ingin digunakan.',
            ]);
        }

        $paymentMethod->delete();

        return back()->with('success', 'Metode pembayaran berhasil dihapus.');
    }

    private function validatedData(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('payment_methods')
                    ->where('tenant_id', $tenantId)
                    ->ignore($ignoreId),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    private function assertPaymentMethodTenant(PaymentMethod $paymentMethod, int $tenantId): void
    {
        abort_if((int) $paymentMethod->tenant_id !== $tenantId, 404);
    }
}
