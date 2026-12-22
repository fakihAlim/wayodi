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

            $pendingDispatch = SendWhatsAppMessageJob::dispatch($message->id, $typingOverride)
                ->onQueue('wa-outbound');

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
}
