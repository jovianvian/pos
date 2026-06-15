<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\OperationalExpense;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class OperationalExpenseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $dateFrom = $request->date('date_from');
        $dateTo = $request->date('date_to');
        $category = $request->string('category')->toString();
        $search = $request->string('search')->toString();

        if (! Schema::hasTable('operational_expenses')) {
            $branches = Branch::query()
                ->where('tenant_id', $user->tenant_id)
                ->when($user->branch_id, fn ($query) => $query->whereKey($user->branch_id))
                ->orderBy('name')
                ->get();

            return view('expenses.index', [
                'expenses' => new LengthAwarePaginator([], 0, 20),
                'branches' => $branches,
                'categories' => OperationalExpense::CATEGORIES,
                'paymentMethods' => OperationalExpense::PAYMENT_METHODS,
                'summary' => [
                    'total' => 0,
                    'salary' => 0,
                    'rent' => 0,
                    'infrastructure' => 0,
                ],
            ])->with('error', 'Tabel beban operasional belum tersedia. Jalankan migration database di server.');
        }

        $baseQuery = OperationalExpense::query()
            ->with(['branch', 'creator'])
            ->where('tenant_id', $user->tenant_id)
            ->when($user->branch_id, fn ($query) => $query->where('branch_id', $user->branch_id))
            ->when($dateFrom, fn ($query) => $query->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('expense_date', '<=', $dateTo))
            ->when($category, fn ($query) => $query->where('category', $category))
            ->when($search, function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('expense_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('payee', 'like', "%{$search}%");
                });
            });

        $expenses = (clone $baseQuery)
            ->latest('expense_date')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $branches = Branch::query()
            ->where('tenant_id', $user->tenant_id)
            ->when($user->branch_id, fn ($query) => $query->whereKey($user->branch_id))
            ->orderBy('name')
            ->get();

        $summary = [
            'total' => (clone $baseQuery)->sum('amount'),
            'salary' => (clone $baseQuery)->where('category', 'salary')->sum('amount'),
            'rent' => (clone $baseQuery)->where('category', 'rent')->sum('amount'),
            'infrastructure' => (clone $baseQuery)->where('category', 'infrastructure')->sum('amount'),
        ];

        return view('expenses.index', [
            'expenses' => $expenses,
            'branches' => $branches,
            'categories' => OperationalExpense::CATEGORIES,
            'paymentMethods' => OperationalExpense::PAYMENT_METHODS,
            'summary' => $summary,
        ]);
    }

    public function store(Request $request)
    {
        if (! Schema::hasTable('operational_expenses')) {
            return back()->with('error', 'Tabel beban operasional belum tersedia. Jalankan migration database di server.');
        }

        $data = $this->validatedData($request);
        $user = $request->user();

        OperationalExpense::query()->create(array_merge($data, [
            'tenant_id' => $user->tenant_id,
            'created_by' => $user->id,
            'expense_number' => $this->nextExpenseNumber($user->tenant_id),
        ]));

        return back()->with('success', 'Beban operasional berhasil dicatat.');
    }

    public function update(Request $request, OperationalExpense $expense)
    {
        $this->abortIfNotOwned($request, $expense);

        $expense->update($this->validatedData($request));

        return back()->with('success', 'Beban operasional berhasil diperbarui.');
    }

    public function destroy(Request $request, OperationalExpense $expense)
    {
        $this->abortIfNotOwned($request, $expense);
        $expense->delete();

        return back()->with('success', 'Beban operasional berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        $user = $request->user();

        $data = $request->validate([
            'branch_id' => [
                'nullable',
                Rule::exists('branches', 'id')->where(fn ($query) => $query->where('tenant_id', $user->tenant_id)),
            ],
            'category' => ['required', Rule::in(array_keys(OperationalExpense::CATEGORIES))],
            'payee' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(array_keys(OperationalExpense::PAYMENT_METHODS))],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($user->branch_id) {
            $data['branch_id'] = $user->branch_id;
        }

        return $data;
    }

    private function abortIfNotOwned(Request $request, OperationalExpense $expense): void
    {
        $user = $request->user();
        abort_unless($expense->tenant_id === $user->tenant_id, 403);

        if ($user->branch_id) {
            abort_unless($expense->branch_id === $user->branch_id, 403);
        }
    }

    private function nextExpenseNumber(int $tenantId): string
    {
        $prefix = 'EXP-' . now()->format('Ymd') . '-';
        $count = OperationalExpense::query()
            ->where('tenant_id', $tenantId)
            ->where('expense_number', 'like', $prefix . '%')
            ->withTrashed()
            ->count() + 1;

        return $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
