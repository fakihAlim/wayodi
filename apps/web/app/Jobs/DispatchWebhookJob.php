<?php

namespace App\Jobs;

use App\Models\Device;
use App\Models\WebhookDelivery;
use App\Services\WebhookUrlGuard;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Throwable;

class DispatchWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public string $deviceId,
        public string $event,
        public array $payload,
        public ?string $messageId = null,
        public ?string $existingDeliveryId = null,
    ) {
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(): void
    {
        /** @var Device|null $device */
        $device = Device::query()->find($this->deviceId);
        if (! $device || empty($device->webhook_url)) {
            return;
        }

        $delivery = $this->existingDeliveryId
            ? WebhookDelivery::query()->find($this->existingDeliveryId)
            : null;

        if (! $delivery) {
            $delivery = WebhookDelivery::query()->create([
                'tenant_id' => $device->tenant_id,
                'device_id' => $device->id,
                'message_id' => $this->messageId,
                'event' => $this->event,
                'target_url' => $device->webhook_url,
                'payload' => $this->payload,
                'attempt' => $this->attempts(),
                'status' => 'pending',
            ]);
            $this->existingDeliveryId = $delivery->id;
        } else {
            $delivery->update(['attempt' => $this->attempts()]);
        }

        $guard = WebhookUrlGuard::check(
            (string) $device->webhook_url,
            (bool) config('wagateway.allow_private_webhooks', false),
        );
        if (! $guard['allowed']) {
            $delivery->update([
                'http_status' => null,
                'response_excerpt' => $guard['reason'] ?? 'URL webhook diblokir.',
                'status' => 'failed',
            ]);
            return;
        }

        $jsonBody = json_encode($this->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        $signature = hash_hmac('sha256', $jsonBody, (string) $device->webhook_secret);

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'WaGateway-Webhook/1.0',
                    'X-Webhook-Delivery' => $delivery->id,
                    'X-Webhook-Event' => $this->event,
                    'X-Webhook-Signature' => 'sha256=' . $signature,
                ])
                ->withBody($jsonBody, 'application/json')
                ->post($device->webhook_url);

            if ($response->successful()) {
                $delivery->update([
                    'http_status' => $response->status(),
                    'response_excerpt' => mb_substr($response->body(), 0, 1000),
                    'status' => 'success',
                    'delivered_at' => now(),
                ]);
                return;
            }

            $delivery->update([
                'http_status' => $response->status(),
                'response_excerpt' => mb_substr($response->body(), 0, 1000),
                'status' => $this->attempts() >= $this->tries ? 'failed' : 'pending',
            ]);

            if ($this->attempts() < $this->tries) {
                $this->release($this->backoff()[$this->attempts() - 1] ?? 60);
            }
        } catch (Throwable $e) {
            $delivery->update([
                'http_status' => null,
                'response_excerpt' => mb_substr($e->getMessage(), 0, 1000),
                'status' => $this->attempts() >= $this->tries ? 'failed' : 'pending',
            ]);

            if ($this->attempts() < $this->tries) {
                $this->release($this->backoff()[$this->attempts() - 1] ?? 60);
            }
        }
    }
}
