<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dining_table_id')->constrained()->cascadeOnDelete();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->unsignedInteger('guest_count')->default(1);
            $table->string('status')->default('open');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'branch_id', 'status']);
            $table->index(['tenant_id', 'dining_table_id', 'status']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('table_session_id')->nullable()->after('dining_table_id')->constrained('table_sessions')->nullOnDelete();
            $table->index(['tenant_id', 'table_session_id']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'table_session_id']);
            $table->dropForeign(['table_session_id']);
            $table->dropColumn('table_session_id');
        });

        Schema::dropIfExists('table_sessions');
    }
};
