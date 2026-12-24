<?php

namespace App\Services;

use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Device;
use App\Models\Message;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MessageDispatcher
{
    public function __construct(
        protected QuotaGuardService $quotaGuard,
    ) {
    }

    /**
     * @param array{
     *   to: string,
     *   type?: string,
     *   text?: string|null,
     *   media_url?: string|null,
     *   file?: UploadedFile|null,
     *   filename?: string|null,
     *   source?: string,
     *   campaign_id?: string|null,
     *   conversation_id?: string|null,
     *   user_id?: int|null,
     *   options?: array<string, mixed>,
     *   metadata?: array<string, mixed>|null
     * } $input
     */
    public function queueOutbound(Device $device, array $input): Message
    {
        $rawTo = trim((string) ($input['to'] ?? ''));
        if (str_ends_with($rawTo, '@g.us')) {
            $recipient = $rawTo;
        } else {
            $recipient = PhoneNormalizer::normalize($rawTo);
            if ($recipient === null) {
                throw new InvalidArgumentException('Nomor tujuan tidak valid. Gunakan nomor pribadi (contoh: 081234567890 atau 6281234567890) atau JID grup (@g.us).');
            }
        }

        $tenant = $device->tenant;
        $source = (string) ($input['source'] ?? 'api');
        $inferredType = strtolower((string) ($input['type'] ?? ''));
        if ($inferredType === '') {
            $inferredType = (($input['file'] ?? null) instanceof UploadedFile || ! empty($input['media_url'])) ? 'document' : 'text';
        }
        $this->quotaGuard->ensureCanSendMedia($tenant, $inferredType);
        $quotaReserved = $this->quotaGuard->reserveOutboundMessage($tenant);

        try {
            $file = $input['file'] ?? null;
            $mediaUrl = $input['media_url'] ?? null;
            $mediaDisk = null;
            $mediaPath = null;
            $mediaMime = null;
            $mediaFilename = $input['filename'] ?? null;

            if ($file instanceof UploadedFile) {
                $mediaDisk = 'local';
                $mediaPath = $file->store('wa-outbound/' . now()->format('Y-m-d'), $mediaDisk);
                $mediaMime = $file->getMimeType();
                $mediaFilename = $mediaFilename ?: $file->getClientOriginalName();
            }

            $type = strtolower((string) ($input['type'] ?? ''));
            if ($type === '') {
                $type = ($mediaPath !== null || ! empty($mediaUrl)) ? 'document' : 'text';
            }

            $contactId = Contact::query()
                ->where('tenant_id', $tenant->id)
                ->where('phone_number', $recipient)
                ->value('id');

            $options = $input['options'] ?? [];
            $metadata = $input['metadata'] ?? null;
            $conversationId = $input['conversation_id'] ?? null;

            if ($conversationId === null) {
                $isGroup = str_ends_with($recipient, '@g.us');
                $conversation = Conversation::query()->firstOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'device_id' => $device->id,
                        'phone_number' => $recipient,
                    ],
                    [
                        'is_group' => $isGroup,
                        'contact_id' => $contactId,
                        'status' => 'open',
                        'unread_count' => 0,
                    ],
                );
                $conversationId = $conversation->id;

                $preview = (string) (($input['text'] ?? '') !== '' ? $input['text'] : ($mediaFilename ? '[Lampiran] ' . $mediaFilename : '[Media]'));
                $conversation->update([
                    'last_message_preview' => Str::limit($preview, 240),
                    'last_message_direction' => 'outbound',
                    'last_message_at' => now(),
                ]);
            }

            $message = Message::query()->create([
                'tenant_id' => $tenant->id,
                'device_id' => $device->id,
                'contact_id' => $contactId,
                'campaign_id' => $input['campaign_id'] ?? null,
                'conversation_id' => $conversationId,
                'user_id' => $input['user_id'] ?? null,
                'direction' => 'outbound',
                'phone_number' => $recipient,
                'type' => $type,
                'body' => $input['text'] ?? null,
                'media_disk' => $mediaDisk,
                'media_path' => $mediaPath,
                'media_url' => $mediaUrl,
                'media_filename' => $mediaFilename,
                'media_mime' => $mediaMime,
                'status' => 'queued',
                'source' => $input['source'] ?? 'api',
                'metadata' => $metadata,
                'quota_reserved' => $quotaReserved,
                'queued_at' => now(),
            ]);

            $delaySeconds = isset($options['delay_seconds']) ? max(0, min(3600, (int) $options['delay_seconds'])) : 0;
            $typingOverride = array_key_exists('typing', $options) ? (bool) $options['typing'] : null;
            $queueName = (string) ($input['queue'] ?? $this->resolveQueueForSource($source));

            $pendingDispatch = SendWhatsAppMessageJob::dispatch($message->id, $typingOverride)
                ->onQueue($queueName);

            if ($delaySeconds > 0) {
                $pendingDispatch->delay(now()->addSeconds($delaySeconds));
            }

            return $message;
        } catch (\Throwable $e) {
            if ($quotaReserved) {
                // Rollback reserved counter if creation failed before persisting Message
                $tenant->subscription()->where('messages_used', '>', 0)->decrement('messages_used');
            }
            throw $e;
        }
    }

    /**
     * Queue a batch of outbound messages (e.g. broadcast) while reserving quota once,
     * storing any uploaded attachment once, and preloading contacts/conversations in bulk.
     *
     * @param array<int, array{
     *   to: string,
     *   type?: string,
     *   text?: string|null,
     *   media_url?: string|null,
     *   filename?: string|null,
     *   source?: string,
     *   campaign_id?: string|null,
     *   user_id?: int|null,
     *   options?: array<string, mixed>,
     *   metadata?: array<string, mixed>|null
     * }> $items
     */
    public function queueOutboundBatch(Device $device, array $items, ?UploadedFile $sharedFile = null): int
    {
        if ($items === []) {
            return 0;
        }

        $prepared = [];
        $phones = [];
        foreach ($items as $input) {
            $rawTo = trim((string) ($input['to'] ?? ''));
            if (str_ends_with($rawTo, '@g.us')) {
                $recipient = $rawTo;
            } else {
                $recipient = PhoneNormalizer::normalize($rawTo);
                if ($recipient === null) {
                    throw new InvalidArgumentException('Nomor tujuan tidak valid. Gunakan nomor pribadi (contoh: 081234567890 atau 6281234567890) atau JID grup (@g.us).');
                }
            }

            $input['recipient'] = $recipient;
            $prepared[] = $input;
            $phones[$recipient] = $recipient;
        }

        $tenant = $device->tenant;
        $total = count($prepared);
        $batchType = strtolower((string) ($prepared[0]['type'] ?? 'text'));
        if ($sharedFile instanceof UploadedFile && $batchType === '') {
            $batchType = 'document';
        }
        $this->quotaGuard->ensureCanSendMedia($tenant, $batchType);
        $quotaReserved = $this->quotaGuard->reserveOutboundBatch($tenant, $total);
        $createdCount = 0;

        try {
            $mediaDisk = null;
            $mediaPath = null;
            $mediaMime = null;
            $sharedFilename = null;

            if ($sharedFile instanceof UploadedFile) {
                $mediaDisk = 'local';
                $mediaPath = $sharedFile->store('wa-outbound/' . now()->format('Y-m-d'), $mediaDisk);
                $mediaMime = $sharedFile->getMimeType();
                $sharedFilename = $sharedFile->getClientOriginalName();
            }

            $phoneList = array_values($phones);
            $contactsByPhone = Contact::query()
                ->where('tenant_id', $tenant->id)
                ->whereIn('phone_number', $phoneList)
                ->pluck('id', 'phone_number');

            $conversationsByPhone = Conversation::query()
                ->where('tenant_id', $tenant->id)
                ->where('device_id', $device->id)
                ->whereIn('phone_number', $phoneList)
                ->get()
                ->keyBy('phone_number');

            $now = now();

            foreach ($prepared as $input) {
                $recipient = $input['recipient'];
                $mediaUrl = $input['media_url'] ?? null;
                $mediaFilename = $input['filename'] ?? $sharedFilename;
                $contactId = $contactsByPhone->get($recipient);

                $type = strtolower((string) ($input['type'] ?? ''));
                if ($type === '') {
                    $type = ($mediaPath !== null || ! empty($mediaUrl)) ? 'document' : 'text';
                }

                $preview = Str::limit(
                    (string) (($input['text'] ?? '') !== '' ? $input['text'] : ($mediaFilename ? '[Lampiran] ' . $mediaFilename : '[Media]')),
                    240,
                );

                $conversation = $conversationsByPhone->get($recipient);
                if (! $conversation) {
                    $conversation = Conversation::query()->firstOrCreate(
                        [
                            'tenant_id' => $tenant->id,
                            'device_id' => $device->id,
                            'phone_number' => $recipient,
                        ],
                        [
                            'is_group' => str_ends_with($recipient, '@g.us'),
                            'contact_id' => $contactId,
                            'status' => 'open',
                            'unread_count' => 0,
                            'last_message_preview' => $preview,
                            'last_message_direction' => 'outbound',
                            'last_message_at' => $now,
                        ],
                    );
                    $conversationsByPhone->put($recipient, $conversation);
                } else {
                    $conversation->update([
                        'last_message_preview' => $preview,
                        'last_message_direction' => 'outbound',
                        'last_message_at' => $now,
                    ]);
                }

                $options = $input['options'] ?? [];
                $message = Message::query()->create([
                    'tenant_id' => $tenant->id,
                    'device_id' => $device->id,
                    'contact_id' => $contactId,
                    'campaign_id' => $input['campaign_id'] ?? null,
                    'conversation_id' => $conversation->id,
                    'user_id' => $input['user_id'] ?? null,
                    'direction' => 'outbound',
                    'phone_number' => $recipient,
                    'type' => $type,
                    'body' => $input['text'] ?? null,
                    'media_disk' => $mediaDisk,
                    'media_path' => $mediaPath,
                    'media_url' => $mediaUrl,
                    'media_filename' => $mediaFilename,
                    'media_mime' => $mediaMime,
                    'status' => 'queued',
                    'source' => $input['source'] ?? 'broadcast',
                    'metadata' => $input['metadata'] ?? null,
                    'quota_reserved' => $quotaReserved,
                    'queued_at' => $now,
                ]);

                $createdCount++;

                $delaySeconds = isset($options['delay_seconds']) ? max(0, min(86400, (int) $options['delay_seconds'])) : 0;
                $typingOverride = array_key_exists('typing', $options) ? (bool) $options['typing'] : null;
                $queueName = (string) ($input['queue'] ?? $this->resolveQueueForSource((string) ($input['source'] ?? 'broadcast')));

                $pendingDispatch = SendWhatsAppMessageJob::dispatch($message->id, $typingOverride)
                    ->onQueue($queueName);

                if ($delaySeconds > 0) {
                    $pendingDispatch->delay($now->copy()->addSeconds($delaySeconds));
                }
            }

            return $createdCount;
        } catch (\Throwable $e) {
            if ($quotaReserved) {
                $uncreated = $total - $createdCount;
                if ($uncreated > 0) {
                    $sub = $tenant->subscription()->first();
                    if ($sub && $sub->messages_used > 0) {
                        $sub->decrement('messages_used', min($uncreated, (int) $sub->messages_used));
                    }
                }
            }
            throw $e;
        }
    }

    public function resolveQueueForSource(string $source): string
    {
        return match ($source) {
            'inbox', 'dashboard', 'api', 'autoreply' => 'wa-priority',
            'broadcast', 'campaign' => 'wa-broadcast',
            default => 'wa-outbound',
        };
    }
}
