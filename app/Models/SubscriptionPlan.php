<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'code',
        'max_branches',
        'max_users',
        'max_products',
        'trial_days',
        'price_monthly',
        'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];
}

