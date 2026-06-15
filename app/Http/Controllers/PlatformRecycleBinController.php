<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\OperationalExpense;
use App\Models\Product;
use App\Models\ProductModifier;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PlatformRecycleBinController extends Controller
{
    private const MODELS = [
        'tenants' => Tenant::class,
        'users' => User::class,
        'products' => Product::class,
        'branches' => Branch::class,
        'categories' => Category::class,
        'units' => Unit::class,
        'customers' => Customer::class,
        'promotions' => Promotion::class,
        'expenses' => OperationalExpense::class,
        'product_modifiers' => ProductModifier::class,
        'product_variants' => ProductVariant::class,
    ];

    public function index(Request $request)
    {
        $type = $request->string('type')->toString() ?: 'users';
        abort_unless(isset(self::MODELS[$type]), 404);

        $records = $this->deletedRecords($type);

        return view('platform.recycle_bin.index', [
            'records' => $records,
            'types' => array_keys(self::MODELS),
            'type' => $type,
        ]);
    }

    public function restore(string $type, int $id)
    {
        abort_unless(isset(self::MODELS[$type]), 404);

        $modelClass = self::MODELS[$type];
        $record = $modelClass::withTrashed()->whereKey($id)->firstOrFail();
        abort_unless(method_exists($record, 'restore') && $record->trashed(), 422, 'Record ini tidak sedang terhapus.');

        $record->restore();

        return back()->with('success', 'Data berhasil direstore.');
    }

    private function deletedRecords(string $type): Collection
    {
        $modelClass = self::MODELS[$type];

        return $modelClass::onlyTrashed()
            ->latest('deleted_at')
            ->limit(100)
            ->get()
            ->map(fn ($record) => [
                'id' => $record->id,
                'label' => $this->recordLabel($record),
                'tenant_id' => $record->tenant_id ?? null,
                'deleted_at' => $record->deleted_at,
            ]);
    }

    private function recordLabel(object $record): string
    {
        return (string) (
            $record->name
            ?? $record->title
            ?? $record->email
            ?? $record->code
            ?? $record->invoice_number
            ?? ('#'.$record->id)
        );
    }
}
