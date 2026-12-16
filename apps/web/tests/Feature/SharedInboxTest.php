<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Device;
use App\Models\Message;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WaNode;
use App\Services\InboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SharedInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbound_message_creates_conversation_and_agent_can_reply_and_assign(): void
    {
        Queue::fake();

        $owner = User::factory()->create(['name' => 'Owner CS']);
        $agent = User::factory()->create(['name' => 'Agent Rina']);
        $tenant = $owner->tenants()->firstOrFail();
        $tenant->users()->attach($agent->id, ['role' => 'agent']);

        $plan = Plan::query()->create([
            'slug' => 'inbox-plan-' . uniqid(),
            'name' => 'Inbox Plan',
            'max_devices' => 5,
            'monthly_message_limit' => 500,
        ]);

        Subscription::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => now(),
                'expires_at' => now()->addMonth(),
                'messages_used' => 0,
            ],
        );

        $node = WaNode::query()->create([
            'code' => 'node-inbox',
            'name' => 'Node Inbox',
            'base_url' => 'http://127.0.0.1:8081',
            'secret_key' => 'inbox-secret-123',
            'status' => 'online',
        ]);

        $device = Device::query()->create([
            'tenant_id' => $tenant->id,
            'wa_node_id' => $node->id,
            'name' => 'CS Line 1',
            'phone_number' => '628111999888',
            'status' => 'connected',
        ]);

        // Simulate inbound message from Go wa-engine
        $this->postJson('/api/internal/wa-events', [
            'node_id' => 'node-inbox',
            'event' => 'message.received',
            'device_id' => $device->id,
            'data' => [
                'from' => '6285212345678@s.whatsapp.net',
                'push_name' => 'Pak Joko',
                'wa_message_id' => 'WAMID-IN-1',
                'type' => 'text',
                'text' => 'Halo kak, apakah stok ready?',
            ],
        ], [
            'X-Node-Secret' => 'inbox-secret-123',
        ])->assertOk();

        $conversation = Conversation::query()
            ->where('tenant_id', $tenant->id)
            ->where('phone_number', '6285212345678')
            ->firstOrFail();

        $this->assertSame('open', $conversation->status);
        $this->assertSame(1, $conversation->unread_count);
        $this->assertSame('Pak Joko', $conversation->contact_name);

        $inboundMsg = Message::query()->where('wa_message_id', 'WAMID-IN-1')->firstOrFail();
        $this->assertSame($conversation->id, $inboundMsg->conversation_id);

        // Agent replies via InboxService
        $inbox = app(InboxService::class);
        $reply = $inbox->reply($conversation, $agent, 'Halo Pak Joko, stok masih ready ya!');

        $this->assertSame($conversation->id, $reply->conversation_id);
        $this->assertSame($agent->id, $reply->user_id);
        $this->assertSame('inbox', $reply->source);

        $conversation->refresh();
        $this->assertSame(0, $conversation->unread_count);
        $this->assertSame($agent->id, $conversation->assigned_user_id);
        $this->assertSame('outbound', $conversation->last_message_direction);

        // Mark resolved
        $inbox->updateStatus($conversation, 'resolved');
        $this->assertSame('resolved', $conversation->fresh()->status);
        $this->assertNotNull($conversation->fresh()->resolved_at);
    }

    public function test_shared_inbox_and_team_agents_pages_render(): void
    {
        $this->seed();
        $owner = User::query()->where('is_super_admin', true)->firstOrFail();
        $tenant = $owner->tenants()->firstOrFail();

        $this->actingAs($owner)
            ->get("/app/{$tenant->slug}/shared-inbox")
            ->assertOk();

        $this->actingAs($owner)
            ->get("/app/{$tenant->slug}/team-agents")
            ->assertOk();
    }

    public function test_authorized_user_can_view_sent_image_message_media(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::disk('local')->put('wa-outbound/2026-12-16/test.png', 'fake-png-bytes');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $tenant = $owner->tenants()->firstOrFail();

        $node = WaNode::query()->create([
            'code' => 'node-media',
            'name' => 'Node Media',
            'base_url' => 'http://127.0.0.1:8081',
            'secret_key' => 'media-secret',
            'status' => 'online',
        ]);

        $device = Device::query()->create([
            'tenant_id' => $tenant->id,
            'wa_node_id' => $node->id,
            'name' => 'WA Media',
            'phone_number' => '628111555666',
            'status' => 'connected',
        ]);

        $message = Message::query()->create([
            'tenant_id' => $tenant->id,
            'device_id' => $device->id,
            'direction' => 'outbound',
            'phone_number' => '6281234567890',
            'type' => 'image',
            'body' => 'Promo Gambar',
            'media_disk' => 'local',
            'media_path' => 'wa-outbound/2026-12-16/test.png',
            'media_filename' => 'test.png',
            'media_mime' => 'image/png',
            'status' => 'sent',
        ]);

        $this->assertTrue($message->isImage());
        $this->assertNotNull($message->getMediaPreviewUrl());

        $this->actingAs($otherUser)
            ->get(route('messages.media', ['message' => $message->id]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('messages.media', ['message' => $message->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }
}
