<?php

namespace App\Http\Controllers;

use App\Models\TenantSetting;
use Illuminate\Http\Request;

class TenantSettingController extends Controller
{
    public function edit(Request $request)
    {
        $setting = TenantSetting::query()->firstOrCreate(['tenant_id' => $request->user()->tenant_id]);

        return view('settings.edit', compact('setting'));
    }

    public function update(Request $request)
    {
        $setting = TenantSetting::query()->firstOrCreate(['tenant_id' => $request->user()->tenant_id]);

        $data = $request->validate([
            'invoice_prefix' => ['required', 'string', 'max:20'],
            'invoice_padding' => ['required', 'integer', 'min:3', 'max:12'],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_charge_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'allow_negative_stock' => ['nullable', 'boolean'],
            'enable_service_charge' => ['nullable', 'boolean'],
            'enable_discount' => ['nullable', 'boolean'],
            'enable_customer_selection' => ['nullable', 'boolean'],
            'require_shift_to_sell' => ['nullable', 'boolean'],
        ]);

        foreach (['allow_negative_stock', 'enable_service_charge', 'enable_discount', 'enable_customer_selection', 'require_shift_to_sell'] as $field) {
            $data[$field] = $request->boolean($field);
        }

        $setting->update($data);

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
