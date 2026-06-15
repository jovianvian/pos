<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'business_email',
        'business_phone',
        'address',
        'logo_path',
        'timezone',
        'currency',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function settings()
    {
        return $this->hasOne(TenantSetting::class);
    }

    public function diningTables()
    {
        return $this->hasMany(DiningTable::class);
    }
}
