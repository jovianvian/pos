<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperationalExpense extends Model
{
    use BelongsToTenant, SoftDeletes;

    public const CATEGORIES = [
        'salary' => 'Gaji & Tunjangan',
        'rent' => 'Sewa',
        'infrastructure' => 'Infrastruktur',
        'utilities' => 'Listrik, Air, Internet',
        'maintenance' => 'Maintenance',
        'other' => 'Lainnya',
    ];

    public const PAYMENT_METHODS = [
        'cash' => 'Cash',
        'bank_transfer' => 'Transfer Bank',
        'qris' => 'QRIS',
        'debit' => 'Debit',
        'e_wallet' => 'E-Wallet',
        'other' => 'Lainnya',
    ];

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'created_by',
        'expense_number',
        'category',
        'payee',
        'description',
        'amount',
        'expense_date',
        'payment_method',
        'reference_number',
        'notes',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', $this->category));
    }

    public function paymentMethodLabel(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst(str_replace('_', ' ', $this->payment_method));
    }
}
