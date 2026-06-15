<?php

namespace App\Http\Controllers;

use App\Http\Requests\CloseShiftRequest;
use App\Http\Requests\OpenShiftRequest;
use App\Models\Branch;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ShiftController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $branches = Branch::query()
            ->where('is_active', true)
            ->when($user->branch_id, fn ($query) => $query->whereKey($user->branch_id))
            ->orderBy('name')
            ->get();
        $shifts = Shift::query()
            ->with(['branch', 'cashier'])
            ->when($user->branch_id, fn ($query) => $query->where('branch_id', $user->branch_id))
            ->latest('opened_at')
            ->limit(50)
            ->get();

        return view('shifts.index', compact('branches', 'shifts'));
    }

    public function open(OpenShiftRequest $request): RedirectResponse
    {
        $user = $request->user();
        $branch = Branch::query()->whereKey($request->integer('branch_id'))->where('is_active', true)->firstOrFail();
        abort_if($user->branch_id && $user->branch_id !== $branch->id, 403);

        if (Shift::query()->where('branch_id', $branch->id)->where('cashier_id', $user->id)->where('status', 'open')->exists()) {
            return back()->with('error', 'Anda masih memiliki shift aktif di cabang ini.');
        }

        Shift::query()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'cashier_id' => $user->id,
            'opened_at' => now(),
            'opening_cash' => $request->input('opening_cash', 0),
            'status' => 'open',
            'verification_auth_photo' => $request->input('verification_auth_photo'),
            'verification_method' => $request->input('verification_method') ?: ($request->filled('verification_auth_photo') ? 'face' : null),
        ]);

        return redirect()->route('pos.index', ['branch_id' => $branch->id])->with('success', 'Shift berhasil dibuka.');
    }

    public function close(CloseShiftRequest $request, Shift $shift): RedirectResponse
    {
        abort_unless($shift->cashier_id === $request->user()->id, 403);
        abort_if($shift->status !== 'open', 422, 'Shift sudah ditutup.');

        $cashSales = DB::table('payments')
            ->join('orders', 'payments.order_id', '=', 'orders.id')
            ->join('payment_methods', 'payments.payment_method_id', '=', 'payment_methods.id')
            ->where('orders.shift_id', $shift->id)
            ->where('payment_methods.code', 'cash')
            ->where('orders.status', 'paid')
            ->sum('payments.amount');
        $expectedCash = (float) $shift->opening_cash + (float) $cashSales;
        $actualCash = (float) $request->input('actual_cash');

        $shift->update([
            'closed_at' => now(),
            'expected_cash' => $expectedCash,
            'actual_cash' => $actualCash,
            'cash_difference' => $actualCash - $expectedCash,
            'status' => 'closed',
            'verification_close_photo' => $request->input('verification_close_photo'),
        ]);

        return redirect()->route('shifts.index')->with('success', 'Shift berhasil ditutup.');
    }
}
