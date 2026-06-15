<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class QueueNumberService
{
    public function next(int $tenantId, int $branchId): int
    {
        $today = Carbon::today()->toDateString();

        DB::table('branch_daily_sequences')->insertOrIgnore([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'sequence_date' => $today,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('branch_daily_sequences')
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('sequence_date', $today)
            ->lockForUpdate()
            ->first();

        $next = ((int) $sequence->last_number) + 1;

        DB::table('branch_daily_sequences')
            ->where('id', $sequence->id)
            ->update(['last_number' => $next, 'updated_at' => now()]);

        return $next;
    }
}
