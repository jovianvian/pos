<?php

namespace App\Http\Controllers;

use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromotionController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->user()->tenant_id;
        $search = $request->string('search')->toString();

        $promotions = Promotion::query()
            ->where('tenant_id', $tenantId)
            ->when($search, fn ($query) => $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('promotions.index', compact('promotions', 'search'));
    }

    public function store(Request $request)
    {
        Promotion::query()->create($this->validatedData($request));

        return back()->with('success', 'Promo berhasil dibuat.');
    }

    public function update(Request $request, Promotion $promotion)
    {
        abort_unless((int) $promotion->tenant_id === (int) $request->user()->tenant_id, 404);

        $promotion->update($this->validatedData($request));

        return back()->with('success', 'Promo berhasil diperbarui.');
    }

    public function destroy(Request $request, Promotion $promotion)
    {
        abort_unless((int) $promotion->tenant_id === (int) $request->user()->tenant_id, 404);

        $promotion->delete();

        return back()->with('success', 'Promo berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:100'],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'minimum_purchase' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['tenant_id'] = $request->user()->tenant_id;
        $data['minimum_purchase'] = $data['minimum_purchase'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
