<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        DB::table('system_settings')->insert([
            [
                'key' => 'alert_email',
                'value' => 'yodi@uvers.ac.id',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'alert_enabled',
                'value' => '1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'alert_cooldown_minutes',
                'value' => '30',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'worker_heartbeat_timeout_minutes',
                'value' => '5',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Schema::create('campaigns', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUlid('device_id')->constrained('devices')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('text'); // text, image, document, video, audio
            $table->longText('message_template')->nullable();
            $table->string('media_disk', 30)->nullable();
            $table->string('media_path', 500)->nullable();
            $table->string('media_url', 500)->nullable();
            $table->string('media_filename')->nullable();
            $table->string('media_mime', 100)->nullable();
            $table->unsignedSmallInteger('delay_seconds')->default(5);
            $table->boolean('simulate_typing')->default(true);
            $table->string('status', 20)->default('draft'); // draft, scheduled, processing, completed, paused, canceled, failed
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });

        Schema::create('campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->string('phone_number', 25);
            $table->string('recipient_name')->nullable();
            $table->json('variables')->nullable();
            $table->ulid('message_id')->nullable()->index();
            $table->string('status', 20)->default('pending'); // pending, queued, sent, failed, skipped
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'status']);
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUlid('device_id')->constrained('devices')->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->string('phone_number', 25)->index();
            $table->string('contact_name')->nullable();
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('open'); // open, pending, resolved
            $table->unsignedInteger('unread_count')->default(0);
            $table->string('last_message_preview', 255)->nullable();
            $table->string('last_message_direction', 12)->nullable(); // inbound, outbound
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'device_id', 'phone_number']);
            $table->index(['tenant_id', 'status', 'last_message_at']);
            $table->index(['tenant_id', 'assigned_user_id']);
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->ulid('campaign_id')->nullable()->after('contact_id')->index();
            $table->ulid('conversation_id')->nullable()->after('campaign_id')->index();
            $table->foreignId('user_id')->nullable()->after('conversation_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['campaign_id', 'conversation_id']);
        });

        Schema::dropIfExists('conversations');
        Schema::dropIfExists('campaign_recipients');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('system_settings');
    }
};
