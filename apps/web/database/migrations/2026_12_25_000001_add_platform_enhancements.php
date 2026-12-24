<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->boolean('is_pinned')->default(false)->after('auto_download_media');
            $table->boolean('is_archived')->default(false)->after('is_pinned');
            $table->boolean('is_muted')->default(false)->after('is_archived');
            $table->json('labels')->nullable()->after('is_muted');

            $table->index(['tenant_id', 'is_archived', 'is_pinned', 'last_message_at'], 'conv_tenant_arch_pin_last_idx');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->boolean('is_internal_note')->default(false)->after('is_revoked');
            $table->boolean('is_edited')->default(false)->after('is_internal_note');

            $table->index(['tenant_id', 'is_revoked', 'created_at'], 'msg_tenant_revoked_created_idx');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->boolean('is_opted_out')->default(false)->after('auto_download_media');
            $table->timestamp('opted_out_at')->nullable()->after('is_opted_out');
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->unsignedSmallInteger('jitter_max_sec')->default(3)->after('delay_seconds');
            $table->string('send_window_start', 5)->nullable()->after('scheduled_at');
            $table->string('send_window_end', 5)->nullable()->after('send_window_start');
        });

        Schema::create('quick_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('shortcut', 60);
            $table->string('title', 120);
            $table->text('body');
            $table->timestamps();

            $table->unique(['tenant_id', 'shortcut']);
        });

        Schema::create('auto_reply_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUlid('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->string('name', 120);
            $table->string('match_type', 20)->default('contains'); // exact, contains, starts_with, regex
            $table->string('keyword', 255);
            $table->text('response_text')->nullable();
            $table->string('sheet_csv_url', 500)->nullable();
            $table->unsignedSmallInteger('priority')->default(100);
            $table->boolean('is_active')->default(true);
            $table->boolean('stop_on_match')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active', 'priority']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('subject_type', 80)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('auto_reply_rules');
        Schema::dropIfExists('quick_replies');

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['jitter_max_sec', 'send_window_start', 'send_window_end']);
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['is_opted_out', 'opted_out_at']);
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('msg_tenant_revoked_created_idx');
            $table->dropColumn(['is_internal_note', 'is_edited']);
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('conv_tenant_arch_pin_last_idx');
            $table->dropColumn(['is_pinned', 'is_archived', 'is_muted', 'labels']);
        });
    }
};
