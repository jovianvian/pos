<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TenantSetting extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'invoice_prefix',
        'invoice_padding',
        'default_tax_rate',
        'allow_negative_stock',
        'enable_service_charge',
        'service_charge_rate',
        'enable_discount',
        'enable_customer_selection',
        'require_shift_to_sell',
        'receipt_footer',
    ];

    protected $casts = [
        'allow_negative_stock' => 'boolean',
        'enable_service_charge' => 'boolean',
        'enable_discount' => 'boolean',
        'enable_customer_selection' => 'boolean',
        'require_shift_to_sell' => 'boolean',
    ];
}

