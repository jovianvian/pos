<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('name');
            $table->unsignedInteger('capacity')->default(2);
            $table->string('status')->default('available');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'branch_id', 'code']);
        });

        Schema::create('invoice_daily_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('sequence_date');
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'sequence_date']);
        });

        Schema::create('branch_daily_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->date('sequence_date');
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'branch_id', 'sequence_date'], 'branch_queue_daily_unique');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('dining_table_id')->nullable()->after('customer_id')->constrained()->nullOnDelete();
            $table->string('service_mode', 30)->default('takeaway')->after('dining_table_id');
            $table->unsignedBigInteger('queue_number')->nullable()->after('service_mode');
            $table->string('kitchen_status', 30)->default('pending')->after('status');
            $table->uuid('idempotency_key')->nullable()->after('invoice_number');
            $table->unique(['tenant_id', 'idempotency_key']);
            $table->index(['tenant_id', 'branch_id', 'service_mode']);
            $table->index(['tenant_id', 'branch_id', 'kitchen_status']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'idempotency_key']);
            $table->dropIndex(['tenant_id', 'branch_id', 'service_mode']);
            $table->dropIndex(['tenant_id', 'branch_id', 'kitchen_status']);
            $table->dropForeign(['dining_table_id']);
            $table->dropColumn([
                'dining_table_id',
                'service_mode',
                'queue_number',
                'kitchen_status',
                'idempotency_key',
            ]);
        });

        Schema::dropIfExists('branch_daily_sequences');
        Schema::dropIfExists('invoice_daily_sequences');
        Schema::dropIfExists('dining_tables');
    }
};
