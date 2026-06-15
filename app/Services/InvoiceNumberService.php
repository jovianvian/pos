<?php

namespace App\Services;

use App\Models\Order;
use App\Models\TenantSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceNumberService
{
    public function generate(int $tenantId): string
    {
        $setting = TenantSetting::query()->where('tenant_id', $tenantId)->first();
        $prefix = $setting?->invoice_prefix ?: 'INV';
        $padding = $setting?->invoice_padding ?: 6;
        $today = Carbon::now()->format('Ymd');

        $sequenceDate = Carbon::today()->toDateString();
        DB::table('invoice_daily_sequences')->insertOrIgnore([
            'tenant_id' => $tenantId,
            'sequence_date' => $sequenceDate,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('invoice_daily_sequences')
            ->where('tenant_id', $tenantId)
            ->where('sequence_date', $sequenceDate)
            ->lockForUpdate()
            ->first();

        $next = ((int) $sequence->last_number) + 1;
        DB::table('invoice_daily_sequences')
            ->where('id', $sequence->id)
            ->update(['last_number' => $next, 'updated_at' => now()]);

        $seq = str_pad((string) $next, $padding, '0', STR_PAD_LEFT);

        return "{$prefix}-{$today}-{$seq}";
    }
}
