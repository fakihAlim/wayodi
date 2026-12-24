<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->index(['conversation_id', 'created_at', 'id'], 'messages_conv_created_id_idx');
            $table->index(['device_id', 'phone_number', 'created_at', 'id'], 'messages_dev_phone_created_id_idx');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->index(['tenant_id', 'last_message_at', 'updated_at'], 'conversations_tenant_last_msg_idx');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_conv_created_id_idx');
            $table->dropIndex('messages_dev_phone_created_id_idx');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('conversations_tenant_last_msg_idx');
        });
    }
};
