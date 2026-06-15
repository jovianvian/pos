<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'cashier_id',
        'shift_id',
        'customer_id',
        'dining_table_id',
        'table_session_id',
        'service_mode',
        'queue_number',
        'invoice_number',
        'idempotency_key',
        'subtotal',
        'discount_total',
        'tax_total',
        'service_charge_total',
        'grand_total',
        'paid_total',
        'change_amount',
        'status',
        'kitchen_status',
        'notes',
        'ordered_at',
        'paid_at',
    ];

    protected $casts = [
        'ordered_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function diningTable()
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function tableSession()
    {
        return $this->belongsTo(TableSession::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
