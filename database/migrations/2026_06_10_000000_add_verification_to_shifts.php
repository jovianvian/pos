<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->longText('verification_auth_photo')->nullable()->after('status');
            $table->string('verification_method')->nullable()->after('verification_auth_photo'); // misal: 'face', 'manual', 'qr'
        });
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropColumn(['verification_auth_photo', 'verification_method']);
        });
    }
};
