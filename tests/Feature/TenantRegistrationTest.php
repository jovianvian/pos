<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_creates_tenant_owner_and_defaults(): void
    {
        $response = $this->post('/register', [
            'business_name' => 'McD Demo Register',
            'business_email' => 'biz-register@example.com',
            'business_phone' => '08123456789',
            'owner_name' => 'Owner Register',
            'owner_email' => 'owner-register@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');

        $tenant = Tenant::query()->where('slug', 'mcd-demo-register')->first();
        $this->assertNotNull($tenant);
        $this->assertDatabaseHas('tenant_settings', ['tenant_id' => $tenant->id]);
        $this->assertDatabaseHas('tenant_subscriptions', ['tenant_id' => $tenant->id, 'status' => 'active']);
        $this->assertDatabaseHas('branches', ['tenant_id' => $tenant->id, 'code' => 'MAIN']);
        $this->assertDatabaseHas('payment_methods', ['tenant_id' => $tenant->id, 'code' => 'cash']);

        $owner = User::query()->where('email', 'owner-register@example.com')->first();
        $this->assertNotNull($owner);
        $this->assertSame($tenant->id, $owner->tenant_id);
        $this->assertTrue($owner->roles()->where('code', 'owner_tenant')->exists());
        $this->assertSame(6, Role::query()->where('tenant_id', $tenant->id)->count());
        $this->assertSame(1, Branch::query()->where('tenant_id', $tenant->id)->count());
        $this->assertSame(3, PaymentMethod::query()->where('tenant_id', $tenant->id)->count());
        $this->assertSame(1, TenantSetting::query()->where('tenant_id', $tenant->id)->count());
        $this->assertSame(1, TenantSubscription::query()->where('tenant_id', $tenant->id)->count());
    }
}
