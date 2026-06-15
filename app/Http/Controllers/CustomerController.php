<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->user()->tenant_id;
        $search = $request->string('search')->toString();

        $customers = Customer::query()
            ->where('tenant_id', $tenantId)
            ->when($search, fn ($query) => $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('customers.index', compact('customers', 'search'));
    }

    public function store(Request $request)
    {
        Customer::query()->create($this->validatedData($request));

        return back()->with('success', 'Customer berhasil ditambahkan.');
    }

    public function update(Request $request, Customer $customer)
    {
        abort_unless((int) $customer->tenant_id === (int) $request->user()->tenant_id, 404);

        $customer->update($this->validatedData($request, $customer->id));

        return back()->with('success', 'Customer berhasil diperbarui.');
    }

    public function destroy(Request $request, Customer $customer)
    {
        abort_unless((int) $customer->tenant_id === (int) $request->user()->tenant_id, 404);

        $customer->delete();

        return back()->with('success', 'Customer berhasil dihapus.');
    }

    private function validatedData(Request $request, ?int $ignoreId = null): array
    {
        $tenantId = $request->user()->tenant_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers', 'email')->where('tenant_id', $tenantId)->ignore($ignoreId),
            ],
            'address' => ['nullable', 'string'],
            'birth_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['tenant_id'] = $tenantId;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
