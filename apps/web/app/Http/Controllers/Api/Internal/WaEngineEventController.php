<?php

namespace App\Http\Controllers\Api\Internal;

use App\Http\Controllers\Controller;
use App\Jobs\DispatchWebhookJob;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Device;
use App\Models\Message;
use App\Models\WaNode;
use App\Services\AutoReplyService;
use App\Services\ChatwootService;
use App\Services\MediaAutoDownloadService;
use App\Services\PhoneNormalizer;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WaEngineEventController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $nodeCode = (string) $request->input('node_id', '');
        $providedSecret = (string) $request->header('X-Node-Secret', '');

        $node = WaNode::query()->where('code', $nodeCode)->first()
            ?? WaNode::query()->first();

        $expectedSecret = $node ? (string) $node->secret_key : (string) config('wagateway.default_node.secret');

        if ($providedSecret === '' || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json(['success' => false, 'error' => 'Unauthorized node secret'], 401);
        }

        if ($node) {
            $node->update(['status' => 'online', 'last_seen_at' => now()]);
        }

        $event = (string) $request->input('event');
        $deviceId = (string) $request->input('device_id');
        $data = (array) $request->input('data', []);

        /** @var Device|null $device */
        $device = Device::query()->find($deviceId);
        if (! $device) {
            return response()->json(['success' => true, 'ignored' => 'unknown_device']);
        }

        match ($event) {
            'device.qr' => $device->update([
                'status' => 'qr_waiting',
                'last_qr_code' => $data['qr_code'] ?? null,
                'last_pairing_code' => null,
            ]),
            'device.pairing_code' => $device->update([
                'status' => 'pairing_waiting',
                'last_pairing_code' => $data['pairing_code'] ?? null,
                'last_qr_code' => null,
            ]),
            'device.status' => $this->handleDeviceStatus($device, $data),
            'message.status' => $this->handleMessageReceipt($device, $data),
            'message.received' => $this->handleInboundMessage($device, $data),
            'message.revoked' => $this->handleRevokedMessage($device, $data),
            'message.edited' => $this->handleEditedMessage($device, $data),
            default => null,
        };

        return response()->json(['success' => true]);
    }

    protected function handleDeviceStatus(Device $device, array $data): void
    {
        $status = (string) ($data['status'] ?? 'disconnected');

        $updates = [
            'status' => $status,
        ];

        if ($status === 'connected') {
            $updates['last_qr_code'] = null;
            $updates['last_pairing_code'] = null;
            $updates['last_connected_at'] = now();
            $updates['last_disconnected_reason'] = null;

            if (! empty($data['phone_number'])) {
                $updates['phone_number'] = PhoneNormalizer::normalize((string) $data['phone_number']) ?? $data['phone_number'];
            }
            if (! empty($data['jid'])) {
                $updates['wa_jid'] = (string) $data['jid'];
            }
            if (! empty($data['push_name'])) {
                $updates['push_name'] = (string) $data['push_name'];
            }
        } else {
            $updates['last_qr_code'] = null;
            $updates['last_pairing_code'] = null;
            if (! empty($data['reason'])) {
                $updates['last_disconnected_reason'] = (string) $data['reason'];
            }
        }

        $device->update($updates);

        if ($status === 'connected') {
            app(MediaAutoDownloadService::class)->syncDevice($device, deferred: true);
        }

        if ($device->wantsWebhookEvent('device.status')) {
            DispatchWebhookJob::dispatch(
                deviceId: $device->id,
                event: 'device.status',
                payload: [
                    'event' => 'device.status',
                    'device_id' => $device->id,
                    'phone_number' => $device->phone_number,
                    'status' => $status,
                    'reason' => $data['reason'] ?? null,
                    'timestamp' => now()->toIso8601String(),
                ],
            )->onQueue('webhooks');
        }
    }

    protected function handleMessageReceipt(Device $device, array $data): void
    {
        $waMessageId = (string) ($data['wa_message_id'] ?? '');
        $newStatus = (string) ($data['status'] ?? '');

        if ($waMessageId === '' || ! in_array($newStatus, ['sent', 'delivered', 'read'], true)) {
            return;
        }

        /** @var Message|null $message */
        $message = Message::query()
            ->where('device_id', $device->id)
            ->where('wa_message_id', $waMessageId)
            ->first();

        if (! $message || ! $message->canTransitionTo($newStatus)) {
            return;
        }

        $receiptAt = ! empty($data['receipt_at'])
            ? Carbon::createFromTimestamp((int) $data['receipt_at'])
            : now();

        $updates = ['status' => $newStatus];
        if ($newStatus === 'sent' && ! $message->sent_at) {
            $updates['sent_at'] = $receiptAt;
        }
        if ($newStatus === 'delivered') {
            $updates['delivered_at'] = $receiptAt;
            $updates['sent_at'] = $message->sent_at ?? $receiptAt;
        }
        if ($newStatus === 'read') {
            $updates['read_at'] = $receiptAt;
            $updates['delivered_at'] = $message->delivered_at ?? $receiptAt;
            $updates['sent_at'] = $message->sent_at ?? $receiptAt;
        }

        $message->update($updates);

        if ($device->wantsWebhookEvent('message.status')) {
            DispatchWebhookJob::dispatch(
                deviceId: $device->id,
                event: 'message.status',
                payload: [
                    'event' => 'message.status',
                    'message_id' => $message->id,
                    'wa_message_id' => $waMessageId,
                    'device_id' => $device->id,
                    'to' => $message->phone_number,
                    'status' => $newStatus,
                    'metadata' => $message->metadata,
                    'timestamp' => $receiptAt->toIso8601String(),
                ],
                messageId: $message->id,
            )->onQueue('webhooks');
        }
    }

    protected function handleRevokedMessage(Device $device, array $data): void
    {
        $waMessageId = (string) ($data['wa_message_id'] ?? '');
        if ($waMessageId === '') {
            return;
        }

        $revokedAt = ! empty($data['revoked_at'])
            ? Carbon::createFromTimestamp((int) $data['revoked_at'])
            : now();
        $revokedBy = ! empty($data['revoked_by']) ? Str::limit((string) $data['revoked_by'], 40, '') : null;

        /** @var Message|null $message */
        $message = Message::query()
            ->where('device_id', $device->id)
            ->where('wa_message_id', $waMessageId)
            ->first();

        if (! $message) {
            // Buffer briefly in case message.revoked arrives before message.received finishes saving.
            Cache::put("pending_revoke:{$device->id}:{$waMessageId}", [
                'revoked_at' => $revokedAt->timestamp,
                'revoked_by' => $revokedBy,
            ], 300);

            return;
        }

        if ($message->is_revoked) {
            return;
        }

        // Keep original body, media, and metadata intact so CS agents can still read revoked messages.
        $message->update([
            'is_revoked' => true,
            'revoked_at' => $revokedAt,
            'revoked_by' => $revokedBy,
        ]);
    }

    protected function handleEditedMessage(Device $device, array $data): void
    {
        $waMessageId = (string) ($data['wa_message_id'] ?? '');
        $newText = (string) ($data['text'] ?? '');
        if ($waMessageId === '' || $newText === '') {
            return;
        }

        /** @var Message|null $message */
        $message = Message::query()
            ->where('device_id', $device->id)
            ->where('wa_message_id', $waMessageId)
            ->first();

        if (! $message) {
            return;
        }

        $meta = is_array($message->metadata) ? $message->metadata : [];
        $meta['edited'] = true;
        $meta['edited_at'] = ! empty($data['edited_at'])
            ? Carbon::createFromTimestamp((int) $data['edited_at'])->toIso8601String()
            : now()->toIso8601String();
        if (! isset($meta['original_body'])) {
            $meta['original_body'] = $message->body;
        }
        $history = is_array($meta['edit_history'] ?? null) ? $meta['edit_history'] : [];
        if ($message->body !== null && $message->body !== '' && $message->body !== $newText) {
            $history[] = [
                'body' => $message->body,
                'replaced_at' => $meta['edited_at'],
            ];
            $meta['edit_history'] = array_slice($history, -20);
        }

        $message->update([
            'body' => $newText,
            'is_edited' => true,
            'metadata' => $meta,
        ]);
    }

    protected function handleInboundMessage(Device $device, array $data): void
    {
        $rawFrom = trim((string) ($data['from'] ?? ''));
        $isFromMe = (bool) ($data['is_from_me'] ?? false);
        $isHistory = (bool) ($data['is_history'] ?? false);
        $isGroup = (bool) ($data['is_group'] ?? false) || str_ends_with($rawFrom, '@g.us');

        if ($isGroup) {
            $chatJid = trim((string) ($data['chat_jid'] ?? $rawFrom));
            if (! str_ends_with($chatJid, '@g.us')) {
                return;
            }
            $conversationKey = $chatJid;
            $senderPhone = PhoneNormalizer::normalize((string) ($data['sender_phone'] ?? ''));
        } else {
            $normalized = PhoneNormalizer::normalize($rawFrom);
            if ($normalized === null) {
                return;
            }
            $conversationKey = $normalized;
            $senderPhone = $normalized;
        }

        $msgType = (string) ($data['type'] ?? 'text');
        $mimeType = ! empty($data['mime_type']) ? strtolower(trim(explode(';', (string) $data['mime_type'])[0])) : null;
        $filename = ! empty($data['filename']) ? basename((string) $data['filename']) : null;
        $hasIncomingMedia = (! empty($data['media_base64']) && is_string($data['media_base64'])) || ! empty($data['media_id']);

        $waMessageId = (string) ($data['wa_message_id'] ?? '');
        if ($waMessageId !== '') {
            /** @var Message|null $existingMessage */
            $existingMessage = Message::query()
                ->where('device_id', $device->id)
                ->where('wa_message_id', $waMessageId)
                ->first();

            if ($existingMessage) {
                $existingMeta = is_array($existingMessage->metadata) ? $existingMessage->metadata : [];
                $missingStoredMedia = empty($existingMessage->media_path) && empty($existingMeta['media_node_id']);

                // Backfill media if an earlier history sync stored this message without downloading media.
                if ($missingStoredMedia && $hasIncomingMedia && $msgType !== 'reaction') {
                    [$bfDisk, $bfPath, $bfMime, $bfFilename] = $this->persistInboundMedia($data, $msgType, $mimeType, $filename);
                    $updates = [];
                    if ($bfPath !== null) {
                        $updates['media_disk'] = $bfDisk;
                        $updates['media_path'] = $bfPath;
                    }
                    if ($bfMime !== null) {
                        $updates['media_mime'] = $bfMime;
                    }
                    if ($bfFilename !== null) {
                        $updates['media_filename'] = $bfFilename;
                    }
                    if (! empty($data['media_id'])) {
                        $existingMeta['media_node_id'] = (string) $data['media_id'];
                        $existingMeta['media_size'] = isset($data['media_size']) ? (int) $data['media_size'] : null;
                        unset($existingMeta['media_download_error']);
                        $updates['metadata'] = $existingMeta;
                    } elseif (! empty($data['media_download_error'])) {
                        $existingMeta['media_download_error'] = Str::limit((string) $data['media_download_error'], 240);
                        $updates['metadata'] = $existingMeta;
                    }
                    if ($updates !== []) {
                        $existingMessage->update($updates);
                    }
                }

                return;
            }
        }

        $contact = $isGroup
            ? null
            : Contact::query()
                ->where('tenant_id', $device->tenant_id)
                ->where('phone_number', $conversationKey)
                ->first();

        $receivedAt = ! empty($data['received_at'])
            ? Carbon::createFromTimestamp((int) $data['received_at'])
            : now();

        // Apply reaction directly onto the target message metadata instead of creating a standalone bubble.
        if ($msgType === 'reaction') {
            $targetWaId = (string) ($data['filename'] ?? '');
            $emoji = (string) ($data['text'] ?? '');
            if ($targetWaId !== '') {
                $targetMsg = Message::query()
                    ->where('device_id', $device->id)
                    ->where('wa_message_id', $targetWaId)
                    ->first();
                if ($targetMsg) {
                    $meta = is_array($targetMsg->metadata) ? $targetMsg->metadata : [];
                    $reactions = is_array($meta['reactions'] ?? null) ? $meta['reactions'] : [];
                    $actor = (string) ($data['sender_phone'] ?? ($isFromMe ? 'me' : 'unknown'));
                    if ($emoji === '') {
                        unset($reactions[$actor]);
                    } else {
                        $reactions[$actor] = $emoji;
                    }
                    $meta['reactions'] = $reactions;
                    $targetMsg->update(['metadata' => $meta]);
                }
            }
            return;
        }

        [$mediaDisk, $mediaPath, $mimeType, $filename] = $this->persistInboundMedia($data, $msgType, $mimeType, $filename);

        $defaultLabel = match ($msgType) {
            'sticker' => '[Sticker]',
            'image' => '[Gambar]',
            'video' => '[Video]',
            'audio' => '[Audio]',
            'location' => '[Lokasi]',
            'contact' => '[Kontak]',
            default => $filename ? '[Media] ' . $filename : '[Media]',
        };
        $previewText = (string) (($data['text'] ?? '') !== '' ? $data['text'] : $defaultLabel);

        $groupName = ! empty($data['group_name']) ? trim((string) $data['group_name']) : null;
        $pushName = trim((string) ($data['push_name'] ?? '')) ?: null;
        $savedName = trim((string) ($data['saved_name'] ?? '')) ?: null;
        $groupSenderName = ($isGroup && $senderPhone)
            ? Contact::query()
                ->where('tenant_id', $device->tenant_id)
                ->where('phone_number', $senderPhone)
                ->value('name')
            : null;
        $senderDisplayName = $groupSenderName ?: ($contact?->name ?: ($savedName ?: ($pushName ?: $senderPhone)));

        $conversation = Conversation::query()->firstOrCreate(
            [
                'tenant_id' => $device->tenant_id,
                'device_id' => $device->id,
                'phone_number' => $conversationKey,
            ],
            [
                'is_group' => $isGroup,
                'auto_download_media' => (bool) ($contact?->auto_download_media ?? false),
                'contact_id' => $contact?->id,
                'contact_name' => $isGroup ? ($groupName ?: $conversationKey) : ($contact?->name ?: ($savedName ?: $pushName)),
                'status' => 'open',
                'unread_count' => 0,
            ],
        );

        $conversationName = $isGroup
            ? ($groupName ?: $conversation->contact_name ?: $conversationKey)
            : ($contact?->name ?: ($savedName ?: ($isFromMe ? $conversation->contact_name : ($pushName ?: $conversation->contact_name))));

        $isNewer = $conversation->last_message_at === null || $receivedAt->greaterThanOrEqualTo($conversation->last_message_at);

        $conversation->forceFill([
            'is_group' => $isGroup,
            'contact_id' => $conversation->contact_id ?? $contact?->id,
            'contact_name' => $conversationName,
            'status' => ($isFromMe || $isHistory) ? $conversation->status : 'open',
            'resolved_at' => ($isFromMe || $isHistory) ? $conversation->resolved_at : null,
            'unread_count' => ($isFromMe || $isHistory) ? $conversation->unread_count : ($conversation->unread_count + 1),
            'last_message_preview' => $isNewer ? Str::limit($isGroup && ! $isFromMe && $senderDisplayName ? "{$senderDisplayName}: {$previewText}" : $previewText, 240) : $conversation->last_message_preview,
            'last_message_direction' => $isNewer ? ($isFromMe ? 'outbound' : 'inbound') : $conversation->last_message_direction,
            'last_message_at' => $isNewer ? $receivedAt : $conversation->last_message_at,
        ])->save();

        $inboundMeta = [];
        if (! empty($data['quoted_message_id'])) {
            $inboundMeta['quoted_message_id'] = (string) $data['quoted_message_id'];
        }
        if (! empty($data['quoted_sender'])) {
            $inboundMeta['quoted_sender'] = (string) $data['quoted_sender'];
        }
        if (! empty($data['quoted_text'])) {
            $inboundMeta['quoted_text'] = (string) $data['quoted_text'];
        }
        if (! empty($data['media_id'])) {
            $inboundMeta['media_node_id'] = (string) $data['media_id'];
            $inboundMeta['media_size'] = isset($data['media_size']) ? (int) $data['media_size'] : null;
        }
        if (! empty($data['media_download_error'])) {
            $inboundMeta['media_download_error'] = Str::limit((string) $data['media_download_error'], 240);
        }
        $inboundMeta = $inboundMeta !== [] ? $inboundMeta : null;

        $pendingRevoke = $waMessageId !== '' ? Cache::pull("pending_revoke:{$device->id}:{$waMessageId}") : null;

        $message = Message::query()->create([
            'tenant_id' => $device->tenant_id,
            'device_id' => $device->id,
            'contact_id' => $contact?->id,
            'conversation_id' => $conversation->id,
            'direction' => $isFromMe ? 'outbound' : 'inbound',
            'phone_number' => $conversationKey,
            'sender_name' => $isFromMe ? 'HP / WhatsApp Web' : $senderDisplayName,
            'type' => $msgType,
            'body' => $data['text'] ?? null,
            'media_disk' => $mediaDisk,
            'media_path' => $mediaPath,
            'media_mime' => $mimeType,
            'media_filename' => $filename,
            'wa_message_id' => $waMessageId ?: null,
            'metadata' => $inboundMeta,
            'status' => $isFromMe ? 'sent' : 'received',
            'is_revoked' => is_array($pendingRevoke),
            'revoked_at' => is_array($pendingRevoke) && ! empty($pendingRevoke['revoked_at'])
                ? Carbon::createFromTimestamp((int) $pendingRevoke['revoked_at'])
                : null,
            'revoked_by' => is_array($pendingRevoke) ? ($pendingRevoke['revoked_by'] ?? null) : null,
            'source' => $isHistory ? 'history' : ($isFromMe ? 'phone' : 'inbound'),
            'sent_at' => $isFromMe ? $receivedAt : null,
            'created_at' => $receivedAt,
        ]);

        if (! $isHistory) {
            app(ChatwootService::class)->mirrorMessage($device, $message, $conversationName);
        }

        if (! $isFromMe && ! $isHistory && $msgType === 'text' && ! empty($data['text'])) {
            app(AutoReplyService::class)->handleInboundText($device, $conversationKey, (string) $data['text'], $contact);
        }

        if (! $isFromMe && ! $isHistory && $device->wantsWebhookEvent('message.received')) {
            DispatchWebhookJob::dispatch(
                deviceId: $device->id,
                event: 'message.received',
                payload: [
                    'event' => 'message.received',
                    'message_id' => $message->id,
                    'wa_message_id' => $message->wa_message_id,
                    'device_id' => $device->id,
                    'device_number' => $device->phone_number,
                    'from' => $conversationKey,
                    'is_group' => $isGroup,
                    'group_name' => $groupName,
                    'sender_phone' => $senderPhone,
                    'sender_name' => $message->sender_name,
                    'type' => $message->type,
                    'text' => $message->body,
                    'mime_type' => $message->media_mime,
                    'filename' => $message->media_filename,
                    'received_at' => $receivedAt->toIso8601String(),
                ],
                messageId: $message->id,
            )->onQueue('webhooks');
        }
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?string, 3: ?string}
     */
    protected function persistInboundMedia(array $data, string $msgType, ?string $mimeType, ?string $filename): array
    {
        $mediaDisk = null;
        $mediaPath = null;

        if (! empty($data['media_base64']) && is_string($data['media_base64'])) {
            $rawBase64 = $data['media_base64'];
            if (str_contains($rawBase64, ',')) {
                $rawBase64 = substr($rawBase64, strpos($rawBase64, ',') + 1);
            }
            $decoded = base64_decode($rawBase64, true);
            if ($decoded !== false && $decoded !== '') {
                if (($mimeType === null || $mimeType === '' || $mimeType === 'application/octet-stream') && class_exists(\finfo::class)) {
                    $finfo = new \finfo(FILEINFO_MIME_TYPE);
                    $sniffed = $finfo->buffer($decoded);
                    if (is_string($sniffed) && $sniffed !== '') {
                        $mimeType = strtolower($sniffed);
                    }
                }
                $ext = match (true) {
                    $filename !== null && pathinfo($filename, PATHINFO_EXTENSION) !== '' => strtolower(pathinfo($filename, PATHINFO_EXTENSION)),
                    $msgType === 'sticker' => 'webp',
                    $mimeType === 'image/png' => 'png',
                    $mimeType === 'image/jpeg', $mimeType === 'image/jpg' => 'jpg',
                    $mimeType === 'image/webp' => 'webp',
                    $mimeType === 'image/gif' => 'gif',
                    $mimeType === 'video/mp4' => 'mp4',
                    $mimeType === 'audio/ogg', $mimeType === 'audio/opus' => 'ogg',
                    $mimeType === 'audio/mpeg' => 'mp3',
                    $mimeType === 'application/pdf' => 'pdf',
                    default => 'bin',
                };
                $mediaDisk = 'local';
                $mediaPath = 'wa-inbound/' . now()->format('Y-m-d') . '/' . Str::ulid() . '.' . $ext;
                Storage::disk($mediaDisk)->put($mediaPath, $decoded);
                if (! $filename) {
                    $prefix = match ($msgType) {
                        'sticker' => 'sticker',
                        'image' => 'image',
                        'video' => 'video',
                        'audio' => 'audio',
                        default => 'media',
                    };
                    $filename = $prefix . '.' . $ext;
                }
            }
        }

        return [$mediaDisk, $mediaPath, $mimeType, $filename];
    }
}
