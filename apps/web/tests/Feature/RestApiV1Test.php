<?php

namespace Tests\Feature;

use App\Jobs\DispatchWebhookJob;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Device;
use App\Models\Message;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WaNode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RestApiV1Test extends TestCase
{
    use RefreshDatabase;

    protected function createWorkspaceWithDevice(
        ?int $monthlyLimit = null,
        string $deviceStatus = 'connected',
    ): array {
        $user = User::factory()->create();
        $tenant = Tenant::query()->create([
            'name' => 'Toko Test',
            'owner_id' => $user->id,
            'is_active' => true,
        ]);
        $tenant->users()->attach($user->id, ['role' => 'owner']);

        $plan = Plan::query()->create([
            'slug' => 'test-plan-' . uniqid(),
            'name' => 'Test Plan',
            'price_monthly' => 50000,
            'max_devices' => 2,
            'monthly_message_limit' => $monthlyLimit,
            'max_contacts' => 100,
            'is_public' => true,
            'is_active' => true,
        ]);

        $subscription = Subscription::query()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'expires_at' => now()->addMonth(),
            'messages_used' => 0,
            'period_resets_at' => now()->addMonth(),
        ]);

        $node = WaNode::query()->create([
            'code' => 'node-test',
            'name' => 'Node Test',
            'base_url' => 'http://127.0.0.1:8081',
            'secret_key' => 'secret-node-123',
            'max_sessions' => 100,
            'status' => 'online',
        ]);

        $device = Device::query()->create([
            'tenant_id' => $tenant->id,
            'wa_node_id' => $node->id,
            'name' => 'WA Utama',
            'phone_number' => '628111222333',
            'status' => $deviceStatus,
            'min_delay_sec' => 0,
            'max_delay_sec' => 0,
            'webhook_url' => 'https://client-app.test/webhook',
            'webhook_events' => ['message.received', 'message.status', 'device.status'],
        ]);

        return [$tenant, $subscription, $node, $device, $device->revealApiToken()];
    }

    public function test_rejects_invalid_device_token(): void
    {
        $this->getJson('/api/v1/device', [
            'Authorization' => 'Bearer invalid_token',
        ])->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'INVALID_DEVICE_TOKEN');
    }

    public function test_queues_outbound_message_and_normalizes_indonesian_phone(): void
    {
        Queue::fake();
        [, , , $device, $token] = $this->createWorkspaceWithDevice();

        $response = $this->postJson('/api/v1/messages', [
            'to' => '0812-3456-7890',
            'type' => 'text',
            'text' => 'Kode OTP Anda adalah 884211',
            'metadata' => ['order_id' => 'ORD-99'],
        ], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertStatus(202)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.to', '6281234567890')
            ->assertJsonPath('data.status', 'queued')
            ->assertJsonPath('data.metadata.order_id', 'ORD-99');

        Queue::assertPushedOn('wa-outbound', SendWhatsAppMessageJob::class);

        $msgId = $response->json('data.id');
        $this->getJson("/api/v1/messages/{$msgId}", [
            'Authorization' => 'Bearer ' . $token,
        ])->assertOk()
            ->assertJsonPath('data.id', $msgId)
            ->assertJsonPath('data.device_id', $device->id);
    }

    public function test_rejects_whatsapp_group_jid_in_personal_only_mode(): void
    {
        [, , , , $token] = $this->createWorkspaceWithDevice();

        $this->postJson('/api/v1/messages', [
            'to' => '120363044556677@g.us',
            'type' => 'text',
            'text' => 'Test group',
        ], [
            'Authorization' => 'Bearer ' . $token,
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_RECIPIENT');
    }

    public function test_enforces_monthly_quota_and_refunds_on_send_failure(): void
    {
        [, $subscription, , $device, $token] = $this->createWorkspaceWithDevice(
            monthlyLimit: 1,
            deviceStatus: 'disconnected',
        );

        Queue::fake([DispatchWebhookJob::class]);

        // Pesan ke-1 dengan kuota 1 pada device disconnected -> job langsung gagal & kuota dikembalikan!
        $first = $this->postJson('/api/v1/messages', [
            'to' => '081299998888',
            'type' => 'text',
            'text' => 'Percobaan gagal karena disconnected',
        ], [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $first->assertStatus(202);
        $msg = Message::query()->findOrFail($first->json('data.id'));
        $this->assertSame('failed', $msg->status);
        $this->assertSame(0, $subscription->fresh()->messages_used);

        // Sambungkan device & mock respons sukses dari Go wa-engine
        $device->update(['status' => 'connected']);
        Http::fake([
            'http://127.0.0.1:8081/sessions/*/messages/send' => Http::response([
                'success' => true,
                'data' => [
                    'wa_message_id' => '3EB0ABCDEF123',
                    'recipient' => '6281299998888',
                ],
            ], 200),
        ]);

        // Kirim ulang -> sukses memotong 1 kuota dan berstatus 'sent'
        $second = $this->postJson('/api/v1/messages', [
            'to' => '081299998888',
            'type' => 'text',
            'text' => 'Pesan berhasil terkirim',
        ], [
            'Authorization' => 'Bearer ' . $token,
        ])->assertStatus(202);

        $sentMsg = Message::query()->findOrFail($second->json('data.id'));
        $this->assertSame('sent', $sentMsg->status);
        $this->assertSame('3EB0ABCDEF123', $sentMsg->wa_message_id);
        $this->assertSame(1, $subscription->fresh()->messages_used);

        // Pengiriman berikutnya harus ditolak 429 karena kuota 1/1 sudah terpakai
        $this->postJson('/api/v1/messages', [
            'to' => '081299998888',
            'type' => 'text',
            'text' => 'Melebihi kuota',
        ], [
            'Authorization' => 'Bearer ' . $token,
        ])->assertStatus(429)
            ->assertJsonPath('error.code', 'QUOTA_EXCEEDED');
    }

    public function test_transitions_message_status_from_sent_to_delivered_and_read_via_engine_callback(): void
    {
        Http::fake([
            'https://client-app.test/webhook' => Http::response(['ok' => true], 200),
        ]);

        [$tenant, , $node, $device] = $this->createWorkspaceWithDevice();

        $message = Message::query()->create([
            'tenant_id' => $tenant->id,
            'device_id' => $device->id,
            'direction' => 'outbound',
            'phone_number' => '6281234567890',
            'type' => 'text',
            'body' => 'Halo',
            'wa_message_id' => 'WA_MSG_777',
            'status' => 'sent',
            'sent_at' => now(),
            'metadata' => ['invoice' => 'INV-01'],
        ]);

        // Callback Delivered
        $this->postJson('/api/internal/wa-events', [
            'event' => 'message.status',
            'node_id' => $node->code,
            'device_id' => $device->id,
            'data' => [
                'wa_message_id' => 'WA_MSG_777',
                'status' => 'delivered',
                'receipt_at' => now()->timestamp,
            ],
        ], [
            'X-Node-Secret' => 'secret-node-123',
        ])->assertOk();

        $this->assertSame('delivered', $message->fresh()->status);
        $this->assertNotNull($message->fresh()->delivered_at);

        // Callback Read
        $this->postJson('/api/internal/wa-events', [
            'event' => 'message.status',
            'node_id' => $node->code,
            'device_id' => $device->id,
            'data' => [
                'wa_message_id' => 'WA_MSG_777',
                'status' => 'read',
                'receipt_at' => now()->timestamp,
            ],
        ], [
            'X-Node-Secret' => 'secret-node-123',
        ])->assertOk();

        $this->assertSame('read', $message->fresh()->status);
        $this->assertNotNull($message->fresh()->read_at);
        $this->assertDatabaseHas('webhook_deliveries', [
            'device_id' => $device->id,
            'event' => 'message.status',
            'status' => 'success',
        ]);
    }
}
