<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('phone_number', 80)->change();
            $table->boolean('is_group')->default(false)->after('phone_number');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->string('phone_number', 80)->change();
            $table->boolean('is_revoked')->default(false)->after('status');
            $table->timestamp('revoked_at')->nullable()->after('is_revoked');
            $table->string('revoked_by', 40)->nullable()->after('revoked_at');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn(['is_revoked', 'revoked_at', 'revoked_by']);
            $table->string('phone_number', 25)->change();
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn('is_group');
            $table->string('phone_number', 25)->change();
        });
    }
};
