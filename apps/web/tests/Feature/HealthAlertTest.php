<?php

namespace Tests\Feature;

use App\Jobs\RecordWorkerHeartbeatJob;
use App\Mail\HealthAlertMail;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WaNode;
use App\Services\HealthAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class HealthAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_alert_email_is_yodi_at_uvers_and_can_be_edited(): void
    {
        $this->seed();

        $service = app(HealthAlertService::class);
        $this->assertSame('yodi@uvers.ac.id', $service->getAlertEmail());

        SystemSetting::setValue('alert_email', 'ops-team@uvers.ac.id');
        $this->assertSame('ops-team@uvers.ac.id', $service->getAlertEmail());

        $admin = User::query()->where('is_super_admin', true)->firstOrFail();
        $this->actingAs($admin)
            ->get('/admin/alert-settings')
            ->assertOk()
            ->assertSee('ops-team@uvers.ac.id');
    }

    public function test_sends_alert_email_when_node_goes_offline_and_when_it_recovers(): void
    {
        Mail::fake();
        Queue::fake();

        $node = WaNode::query()->create([
            'code' => 'node-alert-1',
            'name' => 'Primary Node',
            'base_url' => 'http://127.0.0.1:8081',
            'secret_key' => 'secret-123',
            'max_sessions' => 100,
            'status' => 'online',
        ]);

        Http::fake([
            'http://127.0.0.1:8081/health' => Http::response(['error' => 'down'], 500),
        ]);

        $this->artisan('wagateway:sync-nodes')->assertSuccessful();

        $this->assertSame('offline', $node->fresh()->status);
        Mail::assertSent(HealthAlertMail::class, function (HealthAlertMail $mail): bool {
            return $mail->hasTo('yodi@uvers.ac.id')
                && $mail->severity === 'critical'
                && str_contains($mail->alertTitle, 'WA Node Offline');
        });

        // Cooldown prevents duplicate email on immediate second failure
        Mail::fake();
        $this->artisan('wagateway:sync-nodes')->assertSuccessful();
        Mail::assertNothingSent();

        // Recovery sends resolved notification
        Http::fake([
            'http://127.0.0.1:8081/health' => Http::response([
                'active_sessions' => 4,
                'memory_alloc_mb' => 12.5,
            ], 200),
        ]);

        $this->artisan('wagateway:sync-nodes')->assertSuccessful();

        $this->assertSame('online', $node->fresh()->status);
        Mail::assertSent(HealthAlertMail::class, function (HealthAlertMail $mail): bool {
            return $mail->hasTo('yodi@uvers.ac.id')
                && $mail->severity === 'resolved'
                && str_contains($mail->alertTitle, 'WA Node Pulih');
        });
    }

    public function test_sends_alert_when_worker_heartbeat_is_stale(): void
    {
        Mail::fake();

        SystemSetting::setValue('worker_heartbeat_timeout_minutes', '5');
        SystemSetting::setValue('last_worker_heartbeat_at', now()->subMinutes(10)->toIso8601String());

        $healthy = app(HealthAlertService::class)->checkWorkerHealth();

        $this->assertFalse($healthy);
        Mail::assertSent(HealthAlertMail::class, function (HealthAlertMail $mail): bool {
            return $mail->hasTo('yodi@uvers.ac.id')
                && $mail->severity === 'critical'
                && str_contains($mail->alertTitle, 'Queue Worker');
        });

        // Running heartbeat job updates timestamp and marks worker healthy again
        (new RecordWorkerHeartbeatJob())->handle();
        Mail::fake();

        $healthyAfter = app(HealthAlertService::class)->checkWorkerHealth();
        $this->assertTrue($healthyAfter);
        Mail::assertSent(HealthAlertMail::class, fn (HealthAlertMail $mail): bool => $mail->severity === 'resolved');
    }
}
