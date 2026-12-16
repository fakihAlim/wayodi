<?php

namespace Tests\Unit;

use App\Exceptions\QuotaExceededException;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PhoneNormalizer;
use App\Services\QuotaGuardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotaGuardAndPhoneNormalizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_normalizer_handles_indonesian_formats_and_rejects_groups(): void
    {
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('0812-3456-7890'));
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('+62 812 3456 7890'));
        $this->assertSame('6281234567890', PhoneNormalizer::normalize('6281234567890@s.whatsapp.net'));
        $this->assertNull(PhoneNormalizer::normalize('120363012345@g.us'));
        $this->assertNull(PhoneNormalizer::normalize('12345'));
    }

    public function test_quota_guard_blocks_when_monthly_message_limit_is_reached(): void
    {
        $user = User::factory()->create();
        $tenant = $user->tenants()->firstOrFail();

        $plan = Plan::query()->create([
            'slug' => 'limit-plan-' . uniqid(),
            'name' => 'Limited Plan',
            'max_devices' => 1,
            'monthly_message_limit' => 2,
        ]);

        Subscription::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => now(),
                'expires_at' => now()->addMonth(),
                'messages_used' => 1,
            ],
        );

        $guard = app(QuotaGuardService::class);
        $this->assertTrue($guard->reserveOutboundMessage($tenant));

        $this->expectException(QuotaExceededException::class);
        $guard->reserveOutboundMessage($tenant);
    }
}
