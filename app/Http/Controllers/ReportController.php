<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OperationalExpense;
use App\Models\Payment;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function sales(Request $request)
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;
        $dateFrom = $request->date('date_from')?->startOfDay();
        $dateTo = $request->date('date_to')?->endOfDay();

        $orders = Order::query()
            ->with(['branch', 'cashier', 'payments.paymentMethod'])
            ->where('tenant_id', $tenantId)
            ->when($user->branch_id, fn ($query) => $query->where('branch_id', $user->branch_id))
            ->when($dateFrom, fn ($query) => $query->where('ordered_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->where('ordered_at', '<=', $dateTo))
            ->latest('ordered_at')
            ->paginate(20)
            ->withQueryString();

        $summaryQuery = Order::query()
            ->where('tenant_id', $tenantId)
            ->when($user->branch_id, fn ($query) => $query->where('branch_id', $user->branch_id))
            ->when($dateFrom, fn ($query) => $query->where('ordered_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->where('ordered_at', '<=', $dateTo));

        $summary = [
            'orders' => (clone $summaryQuery)->count(),
            'sales' => (clone $summaryQuery)->whereIn('status', ['paid', 'partially_paid'])->sum('grand_total'),
            'tax' => (clone $summaryQuery)->sum('tax_total'),
            'service' => (clone $summaryQuery)->sum('service_charge_total'),
        ];

        $payments = Payment::query()
            ->join('orders', 'payments.order_id', '=', 'orders.id')
            ->leftJoin('payment_methods', 'payments.payment_method_id', '=', 'payment_methods.id')
            ->where('payments.tenant_id', $tenantId)
            ->when($user->branch_id, fn ($query) => $query->where('orders.branch_id', $user->branch_id))
            ->when($dateFrom, fn ($query) => $query->where('orders.ordered_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->where('orders.ordered_at', '<=', $dateTo))
            ->selectRaw('COALESCE(payment_methods.name, "Unknown") as method_name, SUM(payments.amount) as total')
            ->groupBy('method_name')
            ->get();

        return view('reports.sales', compact('orders', 'summary', 'payments', 'dateFrom', 'dateTo'));
    }

    public function exportSales(Request $request): StreamedResponse
    {
        $user = $request->user();
        $dateFrom = $request->date('date_from')?->startOfDay();
        $dateTo = $request->date('date_to')?->endOfDay();

        $orders = Order::query()
            ->with(['branch', 'cashier'])
            ->where('tenant_id', $user->tenant_id)
            ->when($user->branch_id, fn ($query) => $query->where('branch_id', $user->branch_id))
            ->when($dateFrom, fn ($query) => $query->where('ordered_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->where('ordered_at', '<=', $dateTo))
            ->latest('ordered_at')
            ->get();

        return $this->downloadCsv('sales-report.csv', [
            'Invoice',
            'Cabang',
            'Kasir',
            'Status',
            'Subtotal',
            'Diskon',
            'Pajak',
            'Service Charge',
            'Grand Total',
            'Paid Total',
            'Waktu',
        ], $orders->map(fn (Order $order) => [
            $order->invoice_number,
            $order->branch?->name ?? '-',
            $order->cashier?->name ?? '-',
            $order->status,
            $order->subtotal,
            $order->discount_total,
            $order->tax_total,
            $order->service_charge_total,
            $order->grand_total,
            $order->paid_total,
            $order->ordered_at?->format('Y-m-d H:i:s') ?? '-',
        ]));
    }

    public function products(Request $request)
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $items = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.tenant_id', $tenantId)
            ->when($user->branch_id, fn ($query) => $query->where('orders.branch_id', $user->branch_id))
            ->selectRaw('order_items.name_snapshot, SUM(order_items.qty) as qty, SUM(order_items.total) as total')
            ->groupBy('order_items.name_snapshot')
            ->orderByDesc('qty')
            ->paginate(20);

        return view('reports.products', compact('items'));
    }

    public function exportProducts(Request $request): StreamedResponse
    {
        $user = $request->user();

        $items = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.tenant_id', $user->tenant_id)
            ->when($user->branch_id, fn ($query) => $query->where('orders.branch_id', $user->branch_id))
            ->selectRaw('order_items.name_snapshot, SUM(order_items.qty) as qty, SUM(order_items.total) as total')
            ->groupBy('order_items.name_snapshot')
            ->orderByDesc('qty')
            ->get();

        return $this->downloadCsv('product-sales-report.csv', [
            'Produk',
            'Qty Terjual',
            'Total Penjualan',
        ], $items->map(fn ($item) => [
            $item->name_snapshot,
            $item->qty,
            $item->total,
        ]));
    }

    public function stockMovements(Request $request)
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;

        $movements = StockMovement::query()
            ->with(['branch', 'product', 'creator'])
            ->where('tenant_id', $tenantId)
            ->when($user->branch_id, fn ($query) => $query->where('branch_id', $user->branch_id))
            ->latest()
            ->paginate(30);

        return view('reports.stock-movements', compact('movements'));
    }

    public function exportStockMovements(Request $request): StreamedResponse
    {
        $user = $request->user();

        $movements = StockMovement::query()
            ->with(['branch', 'product', 'creator'])
            ->where('tenant_id', $user->tenant_id)
            ->when($user->branch_id, fn ($query) => $query->where('branch_id', $user->branch_id))
            ->latest()
            ->get();

        return $this->downloadCsv('stock-movement-report.csv', [
            'Tanggal',
            'Cabang',
            'Produk',
            'Tipe',
            'Qty',
            'Stock Before',
            'Stock After',
            'Referensi',
            'User',
            'Catatan',
        ], $movements->map(fn (StockMovement $movement) => [
            $movement->created_at?->format('Y-m-d H:i:s') ?? '-',
            $movement->branch?->name ?? '-',
            $movement->product?->name ?? '-',
            $movement->movement_type,
            $movement->qty,
            $movement->stock_before,
            $movement->stock_after,
            $movement->reference_type ?? '-',
            $movement->creator?->name ?? '-',
            $movement->notes ?? '-',
        ]));
    }

    public function accounting(Request $request)
    {
        $report = $this->buildAccountingReport($request);

        return view('reports.accounting', $report);
    }

    public function exportAccounting(Request $request): StreamedResponse
    {
        $report = $this->buildAccountingReport($request);

        return $this->downloadCsv('accounting-journal-report.csv', [
            'Tanggal',
            'Sumber',
            'Referensi',
            'Keterangan',
            'Akun Debit',
            'Debit',
            'Akun Kredit',
            'Kredit',
        ], $report['journalRows']->map(fn (array $row) => [
            $row['date'],
            $row['source'],
            $row['reference'],
            $row['description'],
            $row['debit_account'],
            $row['debit'],
            $row['credit_account'],
            $row['credit'],
        ]));
    }

    private function buildAccountingReport(Request $request): array
    {
        $user = $request->user();
        $tenantId = $user->tenant_id;
        $dateFrom = $request->date('date_from')?->startOfDay();
        $dateTo = $request->date('date_to')?->endOfDay();
        $journalRows = collect();

        $payments = Payment::query()
            ->join('orders', 'payments.order_id', '=', 'orders.id')
            ->leftJoin('payment_methods', 'payments.payment_method_id', '=', 'payment_methods.id')
            ->where('payments.tenant_id', $tenantId)
            ->where('payments.status', 'paid')
            ->when($user->branch_id, fn ($query) => $query->where('orders.branch_id', $user->branch_id))
            ->when($dateFrom, fn ($query) => $query->where('payments.paid_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->where('payments.paid_at', '<=', $dateTo))
            ->select([
                'payments.amount',
                'payments.paid_at',
                'orders.invoice_number',
                'payment_methods.name as method_name',
            ])
            ->get();

        foreach ($payments as $payment) {
            $amount = (float) $payment->amount;
            $journalRows->push($this->journalRow(
                $this->formatReportDate($payment->paid_at, 'Y-m-d H:i'),
                'Penjualan',
                $payment->invoice_number,
                'Pembayaran transaksi penjualan',
                'Kas/Bank - ' . ($payment->method_name ?? 'Unknown'),
                'Pendapatan Penjualan',
                $amount
            ));
        }

        $orderItems = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.tenant_id', $tenantId)
            ->whereIn('orders.status', ['paid', 'partially_paid'])
            ->when($user->branch_id, fn ($query) => $query->where('orders.branch_id', $user->branch_id))
            ->when($dateFrom, fn ($query) => $query->where('orders.ordered_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->where('orders.ordered_at', '<=', $dateTo))
            ->select([
                'order_items.name_snapshot',
                'order_items.cost',
                'order_items.qty',
                'orders.invoice_number',
                'orders.ordered_at',
            ])
            ->get();

        foreach ($orderItems as $item) {
            $amount = (float) $item->cost * (float) $item->qty;
            if ($amount <= 0) {
                continue;
            }

            $journalRows->push($this->journalRow(
                $this->formatReportDate($item->ordered_at, 'Y-m-d H:i'),
                'HPP',
                $item->invoice_number,
                'Harga pokok produk: ' . $item->name_snapshot,
                'Harga Pokok Penjualan',
                'Persediaan Barang',
                $amount
            ));
        }

        $expenses = Schema::hasTable('operational_expenses')
            ? OperationalExpense::query()
                ->where('tenant_id', $tenantId)
                ->when($user->branch_id, fn ($query) => $query->where('branch_id', $user->branch_id))
                ->when($dateFrom, fn ($query) => $query->whereDate('expense_date', '>=', $dateFrom->toDateString()))
                ->when($dateTo, fn ($query) => $query->whereDate('expense_date', '<=', $dateTo->toDateString()))
                ->get()
            : collect();

        foreach ($expenses as $expense) {
            $journalRows->push($this->journalRow(
                $this->formatReportDate($expense->expense_date, 'Y-m-d'),
                'Beban Operasional',
                $expense->expense_number,
                $expense->description,
                'Beban ' . $expense->categoryLabel(),
                'Kas/Bank - ' . $expense->paymentMethodLabel(),
                (float) $expense->amount
            ));
        }

        $stockRows = $this->stockAccountingRows($request, $dateFrom, $dateTo);
        $journalRows = $journalRows->merge($stockRows);

        $summary = [
            'sales' => $payments->sum('amount'),
            'cogs' => $orderItems->sum(fn ($item) => (float) $item->cost * (float) $item->qty),
            'expenses' => $expenses->sum('amount'),
            'stock_in' => $stockRows->where('source', 'Stok Masuk')->sum('debit'),
            'stock_out' => $stockRows->where('source', 'Stok Keluar')->sum('debit'),
        ];
        $summary['gross_profit'] = $summary['sales'] - $summary['cogs'];
        $summary['net_profit'] = $summary['gross_profit'] - $summary['expenses'] - $summary['stock_out'];
        $summary['debit'] = $journalRows->sum('debit');
        $summary['credit'] = $journalRows->sum('credit');
        $summary['balance'] = $summary['debit'] - $summary['credit'];

        return [
            'journalRows' => $journalRows->sortByDesc('date')->values(),
            'summary' => $summary,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ];
    }

    private function stockAccountingRows(Request $request, $dateFrom, $dateTo): Collection
    {
        if (! Schema::hasTable('stock_movements')) {
            return collect();
        }

        $user = $request->user();
        $inTypes = ['opening_stock', 'purchase', 'adjustment_in', 'transfer_in'];
        $outTypes = ['adjustment_out', 'transfer_out', 'damaged', 'expired', 'other'];

        $movements = StockMovement::query()
            ->with('product')
            ->where('tenant_id', $user->tenant_id)
            ->whereIn('movement_type', array_merge($inTypes, $outTypes))
            ->when($user->branch_id, fn ($query) => $query->where('branch_id', $user->branch_id))
            ->when($dateFrom, fn ($query) => $query->where('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->where('created_at', '<=', $dateTo))
            ->get();

        return $movements->map(function (StockMovement $movement) use ($inTypes) {
            $amount = abs((float) $movement->qty) * (float) ($movement->product?->cost_price ?? 0);
            $isIn = in_array($movement->movement_type, $inTypes, true);

            return $this->journalRow(
                $movement->created_at?->format('Y-m-d H:i') ?? '-',
                $isIn ? 'Stok Masuk' : 'Stok Keluar',
                strtoupper((string) $movement->movement_type) . '-' . $movement->id,
                ($movement->product?->name ?? 'Produk') . ' (' . $movement->movement_type . ')',
                $isIn ? 'Persediaan Barang' : 'Beban/Penyesuaian Stok',
                $isIn ? 'Hutang Dagang/Penyesuaian Stok' : 'Persediaan Barang',
                $amount
            );
        })->filter(fn (array $row) => $row['debit'] > 0)->values();
    }

    private function journalRow(string $date, string $source, string $reference, string $description, string $debitAccount, string $creditAccount, float $amount): array
    {
        return [
            'date' => $date,
            'source' => $source,
            'reference' => $reference,
            'description' => $description,
            'debit_account' => $debitAccount,
            'debit' => round($amount, 2),
            'credit_account' => $creditAccount,
            'credit' => round($amount, 2),
        ];
    }

    private function formatReportDate(mixed $value, string $format): string
    {
        if (blank($value)) {
            return '-';
        }

        return $value instanceof \DateTimeInterface
            ? $value->format($format)
            : Carbon::parse($value)->format($format);
    }

    private function downloadCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
