<?php

namespace Tests\Unit;

use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Plan;
use App\Services\AutoReplyService;
use App\Services\WebhookUrlGuard;
use PHPUnit\Framework\TestCase;

class WebhookUrlGuardAndAutoReplyTest extends TestCase
{
    public function test_webhook_guard_blocks_private_and_loopback_targets(): void
    {
        $this->assertFalse(WebhookUrlGuard::check('http://127.0.0.1/hook')['allowed']);
        $this->assertFalse(WebhookUrlGuard::check('http://localhost:8080/hook')['allowed']);
        $this->assertFalse(WebhookUrlGuard::check('http://10.0.0.5/hook')['allowed']);
        $this->assertFalse(WebhookUrlGuard::check('http://169.254.169.254/latest/meta-data')['allowed']);
        $this->assertFalse(WebhookUrlGuard::check('http://192.168.1.10/hook')['allowed']);
        $this->assertFalse(WebhookUrlGuard::check('file:///etc/passwd')['allowed']);
    }

    public function test_webhook_guard_allows_public_ip_and_respects_override(): void
    {
        $public = WebhookUrlGuard::check(
            'https://example.com/webhook',
            false,
            static fn (): array => ['93.184.216.34'],
        );
        $this->assertTrue($public['allowed']);

        $blockedDns = WebhookUrlGuard::check(
            'https://evil.example/webhook',
            false,
            static fn (): array => ['127.0.0.1'],
        );
        $this->assertFalse($blockedDns['allowed']);

        $override = WebhookUrlGuard::check('http://127.0.0.1:8000/webhook', true);
        $this->assertTrue($override['allowed']);
    }

    public function test_auto_reply_matching_modes(): void
    {
        $this->assertTrue(AutoReplyService::matchesRule('Halo Admin', 'contains', 'admin'));
        $this->assertFalse(AutoReplyService::matchesRule('Halo User', 'contains', 'admin'));

        $this->assertTrue(AutoReplyService::matchesRule('info', 'exact', 'INFO'));
        $this->assertFalse(AutoReplyService::matchesRule('info harga', 'exact', 'info'));

        $this->assertTrue(AutoReplyService::matchesRule('ORDER #123', 'starts_with', 'order'));
        $this->assertFalse(AutoReplyService::matchesRule('mau order #123', 'starts_with', 'order'));

        $this->assertTrue(AutoReplyService::matchesRule('invoice 2026-01', 'regex', 'invoice\s+\d{4}'));
        $this->assertFalse(AutoReplyService::matchesRule('hello', 'regex', '/[invalid/'));
    }

    public function test_watermark_plan_and_message_suffix(): void
    {
        $watermarkPlan = new Plan(['slug' => 'watermark', 'features' => ['remove_watermark' => false]]);
        $unlimitedPlan = new Plan(['slug' => 'unlimited', 'features' => ['remove_watermark' => true]]);

        $this->assertTrue($watermarkPlan->shouldAppendWatermark());
        $this->assertFalse($unlimitedPlan->shouldAppendWatermark());

        $this->assertSame(
            "Halo dunia\n\nSend by wa.yodi.my.id",
            SendWhatsAppMessageJob::applyWatermarkIfNeeded('Halo dunia', 'text'),
        );
        $this->assertSame(
            'Send by wa.yodi.my.id',
            SendWhatsAppMessageJob::applyWatermarkIfNeeded('', 'image'),
        );
        $this->assertSame(
            "Sudah ada\n\nSend by wa.yodi.my.id",
            SendWhatsAppMessageJob::applyWatermarkIfNeeded("Sudah ada\n\nSend by wa.yodi.my.id", 'text'),
        );
        $this->assertSame(
            'caption',
            SendWhatsAppMessageJob::applyWatermarkIfNeeded('caption', 'sticker'),
        );
    }
}
