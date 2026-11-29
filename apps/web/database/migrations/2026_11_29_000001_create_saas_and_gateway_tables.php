<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 25)->nullable()->after('email');
            $table->boolean('is_super_admin')->default(false)->after('password');
            $table->boolean('is_active')->default(true)->after('is_super_admin');
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tenant_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 20)->default('owner'); // owner, admin, agent
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id']);
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_monthly')->default(0); // IDR
            $table->unsignedInteger('max_devices')->nullable(); // null = unlimited
            $table->unsignedInteger('monthly_message_limit')->nullable(); // null = unlimited
            $table->unsignedInteger('max_contacts')->nullable(); // null = unlimited
            $table->unsignedSmallInteger('media_retention_days')->default(7);
            $table->json('features')->nullable();
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->restrictOnDelete();
            $table->string('status', 20)->default('active'); // active, trialing, past_due, expired, canceled
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable(); // null = lifetime / internal unlimited
            $table->unsignedInteger('messages_used')->default(0);
            $table->timestamp('period_resets_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });

        Schema::create('wa_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('base_url');
            $table->text('secret_key'); // encrypted cast
            $table->unsignedInteger('max_sessions')->default(250);
            $table->unsignedInteger('active_sessions_count')->default(0);
            $table->string('status', 20)->default('online'); // online, maintenance, offline
            $table->decimal('memory_mb', 8, 2)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('wa_node_id')->constrained('wa_nodes')->restrictOnDelete();
            $table->string('name');
            $table->string('phone_number', 25)->nullable()->index();
            $table->string('wa_jid', 80)->nullable();
            $table->string('push_name')->nullable();
            $table->string('api_token_prefix', 16);
            $table->string('api_token_hash', 64)->unique();
            $table->text('api_token_encrypted');
            $table->string('status', 25)->default('disconnected'); // disconnected, connecting, qr_waiting, pairing_waiting, connected, logged_out
            $table->text('last_qr_code')->nullable();
            $table->string('last_pairing_code', 32)->nullable();
            $table->unsignedSmallInteger('min_delay_sec')->default(2);
            $table->unsignedSmallInteger('max_delay_sec')->default(5);
            $table->boolean('simulate_typing')->default(false);
            $table->string('webhook_url', 500)->nullable();
            $table->string('webhook_secret', 128)->nullable();
            $table->json('webhook_events')->nullable();
            $table->timestamp('last_connected_at')->nullable();
            $table->string('last_disconnected_reason')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });

        Schema::create('contact_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->string('color', 20)->default('primary');
            $table->string('description')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone_number', 25);
            $table->boolean('is_wa_registered')->nullable();
            $table->timestamp('wa_verified_at')->nullable();
            $table->json('custom_attributes')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'phone_number']);
            $table->index(['tenant_id', 'name']);
        });

        Schema::create('contact_contact_group', function (Blueprint $table) {
            $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
            $table->foreignId('contact_group_id')->constrained('contact_groups')->cascadeOnDelete();
            $table->primary(['contact_id', 'contact_group_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUlid('device_id')->constrained('devices')->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->string('direction', 12)->default('outbound'); // outbound, inbound
            $table->string('phone_number', 25)->index();
            $table->string('sender_name')->nullable();
            $table->string('type', 20)->default('text'); // text, image, document, video, audio
            $table->longText('body')->nullable();
            $table->string('media_disk', 30)->nullable();
            $table->string('media_path', 500)->nullable();
            $table->string('media_url', 500)->nullable();
            $table->string('media_filename')->nullable();
            $table->string('media_mime', 100)->nullable();
            $table->string('wa_message_id', 100)->nullable();
            $table->string('status', 20)->default('queued'); // queued, processing, sent, delivered, read, failed, received
            $table->text('error_message')->nullable();
            $table->string('source', 20)->default('api'); // api, dashboard, inbound
            $table->json('metadata')->nullable();
            $table->boolean('quota_reserved')->default(false);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
            $table->index(['device_id', 'status']);
            $table->index(['device_id', 'wa_message_id']);
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUlid('device_id')->constrained('devices')->cascadeOnDelete();
            $table->ulid('message_id')->nullable()->index();
            $table->string('event', 40); // message.status, message.received, device.status
            $table->string('target_url', 500);
            $table->json('payload');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('response_excerpt')->nullable();
            $table->unsignedTinyInteger('attempt')->default(1);
            $table->string('status', 20)->default('pending'); // pending, success, failed
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
            $table->index(['device_id', 'status']);
        });

        // Kerangka tabel Billing SaaS Fase 2 (siap dihubungkan ke Midtrans/Tripay/Duitku)
        Schema::create('invoices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->restrictOnDelete();
            $table->string('invoice_number', 50)->unique();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 10)->default('IDR');
            $table->string('payment_gateway', 30)->nullable(); // tripay, midtrans, duitku, xendit, manual
            $table->string('gateway_reference', 100)->nullable()->index();
            $table->string('payment_url', 500)->nullable();
            $table->string('status', 20)->default('unpaid'); // unpaid, paid, expired, canceled
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('contact_contact_group');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('contact_groups');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('wa_nodes');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('tenant_user');
        Schema::dropIfExists('tenants');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'is_super_admin', 'is_active']);
        });
    }
};
