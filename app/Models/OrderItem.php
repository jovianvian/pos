<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'order_id',
        'product_id',
        'product_variant_id',
        'name_snapshot',
        'sku_snapshot',
        'notes',
        'price',
        'cost',
        'qty',
        'discount',
        'tax',
        'subtotal',
        'total',
    ];

    public function modifiers()
    {
        return $this->hasMany(OrderItemModifier::class);
    }
}
