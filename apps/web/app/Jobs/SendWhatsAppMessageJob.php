<?php

namespace App\Jobs;

use App\Models\Message;
use App\Services\QuotaGuardService;
use App\Services\WaEngineClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 25;

    public int $maxExceptions = 2;

    public function __construct(
        public string $messageId,
        public ?bool $typingOverride = null,
    ) {
    }

    public function handle(WaEngineClient $engine, QuotaGuardService $quotaGuard): void
    {
        /** @var Message|null $message */
        $message = Message::query()
            ->with(['device.waNode', 'tenant.subscription.plan'])
            ->find($this->messageId);

        if (! $message || ! in_array($message->status, ['queued', 'processing'], true)) {
            return;
        }

        $device = $message->device;
        if (! $device || $device->status !== 'connected') {
            $this->markFailed($message, 'Perangkat WhatsApp tidak sedang terhubung (status: ' . ($device?->status ?? 'missing') . ').', $quotaGuard);
            return;
        }

        // Per-device anti-ban spacing lock: prevents burst sending on the same phone number
        // while releasing the worker immediately to process other devices' messages.
        $pacingKey = "wa_device_next_allowed:{$device->id}";
        $nextAllowedTs = (int) Cache::get($pacingKey, 0);
        $nowTs = now()->timestamp;

        if ($nextAllowedTs > $nowTs) {
            $waitSec = max(1, min(30, $nextAllowedTs - $nowTs));
            $this->release($waitSec);
            return;
        }

        $lock = Cache::lock("wa_device_sending_lock:{$device->id}", 45);
        if (! $lock->get()) {
            $this->release(2);
            return;
        }

        try {
            $minDelay = max(0, (int) $device->min_delay_sec);
            $maxDelay = max($minDelay, (int) $device->max_delay_sec);
            $spacing = $maxDelay > $minDelay ? random_int($minDelay, $maxDelay) : $minDelay;
            if ($spacing > 0) {
                Cache::put($pacingKey, now()->timestamp + $spacing, 120);
            }

            $message->update(['status' => 'processing']);

            $payload = [
                'to' => $message->phone_number,
                'type' => $message->type,
                'text' => (string) ($message->body ?? ''),
                'filename' => $message->media_filename,
                'mime_type' => $message->media_mime,
                'typing' => $this->typingOverride ?? (bool) $device->simulate_typing,
                'typing_duration_sec' => 2,
            ];

            $meta = is_array($message->metadata) ? $message->metadata : [];
            if (! empty($meta['reply_message_id'])) {
                $payload['reply_message_id'] = (string) $meta['reply_message_id'];
            }
            if (! empty($meta['reply_sender'])) {
                $payload['reply_sender'] = (string) $meta['reply_sender'];
            }
            if (! empty($meta['reply_text'])) {
                $payload['reply_text'] = (string) $meta['reply_text'];
            }
            if (! empty($meta['mentions']) && is_array($meta['mentions'])) {
                $payload['mentions'] = array_values(array_map('strval', $meta['mentions']));
            }

            foreach (['latitude', 'longitude', 'location_name', 'location_address', 'contact_name', 'contact_phone', 'vcard', 'poll_question', 'poll_selectable_count'] as $extraKey) {
                if (array_key_exists($extraKey, $meta) && $meta[$extraKey] !== null && $meta[$extraKey] !== '') {
                    $payload[$extraKey] = $meta[$extraKey];
                }
            }
            if (! empty($meta['poll_options']) && is_array($meta['poll_options'])) {
                $payload['poll_options'] = array_values(array_map('strval', $meta['poll_options']));
            }
            foreach (['forward', 'link_preview', 'view_once'] as $boolKey) {
                if (! empty($meta[$boolKey])) {
                    $payload[$boolKey] = true;
                }
            }

            if (! empty($message->media_path) && ! empty($message->media_disk)) {
                $disk = Storage::disk($message->media_disk);
                if (! $disk->exists($message->media_path)) {
                    $this->markFailed($message, 'Berkas lampiran tidak ditemukan di penyimpanan lokal.', $quotaGuard);
                    return;
                }
                $payload['media_base64'] = base64_encode((string) $disk->get($message->media_path));
            } elseif (! empty($message->media_url)) {
                $payload['media_url'] = $message->media_url;
            }

            $plan = $message->tenant?->subscription?->plan;
            $watermarked = false;
            if ($plan && $plan->shouldAppendWatermark()) {
                $suffix = (string) config('wagateway.watermark_text', 'Send by wa.yodi.my.id');
                $updatedText = self::applyWatermarkIfNeeded((string) ($payload['text'] ?? ''), (string) ($payload['type'] ?? 'text'), $suffix);
                if ($updatedText !== (string) ($payload['text'] ?? '')) {
                    $payload['text'] = $updatedText;
                    $watermarked = true;
                    $meta['watermarked'] = true;
                }
            }

            $result = $engine->sendMessage($device, $payload);

            $updateData = [
                'status' => 'sent',
                'wa_message_id' => $result['wa_message_id'] ?? null,
                'sent_at' => now(),
                'error_message' => null,
            ];
            if ($watermarked) {
                $updateData['body'] = $payload['text'];
                $updateData['metadata'] = $meta;
            }
            $message->update($updateData);

            app(\App\Services\ChatwootService::class)->mirrorMessage($device, $message);

            if ($device->wantsWebhookEvent('message.status')) {
                DispatchWebhookJob::dispatch(
                    deviceId: $device->id,
                    event: 'message.status',
                    payload: [
                        'event' => 'message.status',
                        'message_id' => $message->id,
                        'wa_message_id' => $message->wa_message_id,
                        'device_id' => $device->id,
                        'to' => $message->phone_number,
                        'status' => 'sent',
                        'metadata' => $message->metadata,
                        'timestamp' => now()->toIso8601String(),
                    ],
                    messageId: $message->id,
                )->onQueue('webhooks');
            }
        } catch (Throwable $e) {
            $this->markFailed($message, $e->getMessage(), $quotaGuard);
        } finally {
            $lock->release();
        }
    }

    protected function markFailed(Message $message, string $reason, QuotaGuardService $quotaGuard): void
    {
        $message->update([
            'status' => 'failed',
            'error_message' => mb_substr($reason, 0, 1000),
            'failed_at' => now(),
        ]);

        $quotaGuard->refundOutboundMessage($message);

        $device = $message->device;
        if ($device && $device->wantsWebhookEvent('message.status')) {
            DispatchWebhookJob::dispatch(
                deviceId: $device->id,
                event: 'message.status',
                payload: [
                    'event' => 'message.status',
                    'message_id' => $message->id,
                    'device_id' => $device->id,
                    'to' => $message->phone_number,
                    'status' => 'failed',
                    'error' => $message->error_message,
                    'metadata' => $message->metadata,
                    'timestamp' => now()->toIso8601String(),
                ],
                messageId: $message->id,
            )->onQueue('webhooks');
        }
    }

    public static function applyWatermarkIfNeeded(string $text, string $type, string $suffix = 'Send by wa.yodi.my.id'): string
    {
        $cleanSuffix = trim($suffix);
        if ($cleanSuffix === '') {
            return $text;
        }

        if (! in_array(strtolower($type), ['text', 'image', 'video', 'document'], true)) {
            return $text;
        }

        $trimmed = rtrim($text);
        if ($trimmed === '') {
            return $cleanSuffix;
        }

        if (str_ends_with(strtolower($trimmed), strtolower($cleanSuffix))) {
            return $text;
        }

        return $trimmed . "\n\n" . $cleanSuffix;
    }
}
