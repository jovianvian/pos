<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('business_email')->nullable();
            $table->string('business_phone', 50)->nullable();
            $table->text('address')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('timezone')->default('Asia/Jakarta');
            $table->string('currency', 10)->default('IDR');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_prefix')->default('INV');
            $table->unsignedInteger('invoice_padding')->default(6);
            $table->decimal('default_tax_rate', 5, 2)->default(0);
            $table->boolean('allow_negative_stock')->default(false);
            $table->boolean('enable_service_charge')->default(false);
            $table->decimal('service_charge_rate', 5, 2)->default(0);
            $table->boolean('enable_discount')->default(true);
            $table->boolean('enable_customer_selection')->default(true);
            $table->boolean('require_shift_to_sell')->default(true);
            $table->text('receipt_footer')->nullable();
            $table->timestamps();
            $table->unique('tenant_id');
        });

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->integer('max_branches')->default(1);
            $table->integer('max_users')->default(2);
            $table->integer('max_products')->default(100);
            $table->integer('trial_days')->default(0);
            $table->decimal('price_monthly', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tenant_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->date('starts_at');
            $table->date('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_subscriptions');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('tenant_settings');
        Schema::dropIfExists('tenants');
    }
};

