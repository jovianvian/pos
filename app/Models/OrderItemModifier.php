<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class OrderItemModifier extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'order_item_id',
        'product_modifier_id',
        'name_snapshot',
        'price_delta',
        'cost_delta',
    ];

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }
}
