<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\Request;

class PlatformAppSettingController extends Controller
{
    public function edit()
    {
        $settings = AppSetting::query()->orderBy('key')->get();

        return view('platform.app_settings.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'settings' => ['nullable', 'array'],
            'settings.*.key' => ['required', 'string', 'max:120'],
            'settings.*.value' => ['nullable', 'string'],
            'settings.*.type' => ['required', 'in:string,boolean,integer,json'],
            'settings.*.description' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data['settings'] ?? [] as $setting) {
            AppSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'] ?? null,
                    'type' => $setting['type'],
                    'description' => $setting['description'] ?? null,
                ]
            );
        }

        return back()->with('success', 'App setting platform berhasil disimpan.');
    }
}
