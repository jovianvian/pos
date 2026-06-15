<?php

namespace App\Http\Controllers;

use App\Services\TenantProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RegisterTenantController extends Controller
{
    public function create()
    {
        return view('auth.register-tenant');
    }

    public function store(Request $request, TenantProvisioningService $provisioning)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'business_email' => ['nullable', 'email', 'max:255'],
            'business_phone' => ['nullable', 'string', 'max:50'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $owner = $provisioning->provision([
            'name' => $data['business_name'],
            'slug' => $this->uniqueSlug($data['business_name']),
            'business_email' => $data['business_email'] ?? $data['owner_email'],
            'business_phone' => $data['business_phone'] ?? null,
        ], [
            'name' => $data['owner_name'],
            'email' => $data['owner_email'],
            'password' => $data['password'],
        ]);

        Auth::login($owner);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Tenant berhasil dibuat. Lengkapi produk dan cabang Anda.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tenant';
        $slug = $base;
        $counter = 2;

        while (\App\Models\Tenant::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
