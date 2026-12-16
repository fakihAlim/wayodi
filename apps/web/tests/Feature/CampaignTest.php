<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignRecipient;
use App\Models\Device;
use App\Models\Message;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WaNode;
use App\Services\MessageTemplateRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_renderer_replaces_variables_and_spintax(): void
    {
        $renderer = app(MessageTemplateRenderer::class);

        $rendered = $renderer->render('{Halo|Hai} {nama}, nomor Anda {phone}.', [
            'nama' => 'Budi',
            'phone' => '628123456789',
        ]);

        $this->assertMatchesRegularExpression('/^(Halo|Hai) Budi, nomor Anda 628123456789\.$/', $rendered);
    }

    public function test_processes_due_scheduled_campaigns_and_skips_future_ones(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $tenant = $user->tenants()->firstOrFail();

        $plan = Plan::query()->create([
            'slug' => 'camp-plan-' . uniqid(),
            'name' => 'Campaign Plan',
            'max_devices' => 5,
            'monthly_message_limit' => 1000,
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
            'code' => 'node-camp',
            'name' => 'Node Camp',
            'base_url' => 'http://127.0.0.1:8081',
            'secret_key' => 'secret-camp',
            'status' => 'online',
        ]);

        $device = Device::query()->create([
            'tenant_id' => $tenant->id,
            'wa_node_id' => $node->id,
            'name' => 'WA Promo',
            'phone_number' => '628111000222',
            'status' => 'connected',
        ]);

        $dueCampaign = Campaign::query()->create([
            'tenant_id' => $tenant->id,
            'device_id' => $device->id,
            'created_by' => $user->id,
            'name' => 'Promo Jatuh Tempo',
            'type' => 'text',
            'message_template' => 'Halo {nama}, promo aktif!',
            'delay_seconds' => 3,
            'status' => 'scheduled',
            'scheduled_at' => now()->subMinute(),
            'total_recipients' => 2,
        ]);

        CampaignRecipient::query()->create([
            'campaign_id' => $dueCampaign->id,
            'phone_number' => '6281211110001',
            'recipient_name' => 'Andi',
            'status' => 'pending',
        ]);
        CampaignRecipient::query()->create([
            'campaign_id' => $dueCampaign->id,
            'phone_number' => '6281211110002',
            'recipient_name' => 'Siti',
            'status' => 'pending',
        ]);

        $futureCampaign = Campaign::query()->create([
            'tenant_id' => $tenant->id,
            'device_id' => $device->id,
            'created_by' => $user->id,
            'name' => 'Promo Besok',
            'type' => 'text',
            'message_template' => 'Besok ya',
            'status' => 'scheduled',
            'scheduled_at' => now()->addDay(),
            'total_recipients' => 1,
        ]);

        $this->artisan('wagateway:process-campaigns')->assertSuccessful();

        $this->assertSame('processing', $dueCampaign->fresh()->status);
        $this->assertSame('scheduled', $futureCampaign->fresh()->status);
        $this->assertSame(2, Message::query()->where('campaign_id', $dueCampaign->id)->count());

        // Simulate messages sent -> sync marks campaign completed
        Message::query()->where('campaign_id', $dueCampaign->id)->update(['status' => 'sent']);
        $this->artisan('wagateway:process-campaigns')->assertSuccessful();

        $dueCampaign->refresh();
        $this->assertSame('completed', $dueCampaign->status);
        $this->assertSame(2, $dueCampaign->sent_count);
    }

    public function test_campaign_filament_pages_render(): void
    {
        $this->seed();
        $owner = User::query()->where('is_super_admin', true)->firstOrFail();
        $tenant = $owner->tenants()->firstOrFail();

        $this->actingAs($owner)
            ->get("/app/{$tenant->slug}/campaigns")
            ->assertOk();

        $this->actingAs($owner)
            ->get("/app/{$tenant->slug}/campaigns/create")
            ->assertOk();
    }
}
