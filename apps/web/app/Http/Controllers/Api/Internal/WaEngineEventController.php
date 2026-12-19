<?php

namespace App\Http\Controllers\Api\Internal;

use App\Http\Controllers\Controller;
use App\Jobs\DispatchWebhookJob;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Device;
use App\Models\Message;
use App\Models\WaNode;
use App\Services\PhoneNormalizer;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        /** @var Message|null $message */
        $message = Message::query()
            ->where('device_id', $device->id)
            ->where('wa_message_id', $waMessageId)
            ->first();

        if (! $message) {
            return;
        }

        $revokedAt = ! empty($data['revoked_at'])
            ? Carbon::createFromTimestamp((int) $data['revoked_at'])
            : now();

        // Keep original body and media intact so CS agents can still read revoked messages.
        $message->update([
            'is_revoked' => true,
            'revoked_at' => $revokedAt,
            'revoked_by' => ! empty($data['revoked_by']) ? Str::limit((string) $data['revoked_by'], 40, '') : null,
        ]);
    }

    protected function handleInboundMessage(Device $device, array $data): void
    {
        $rawFrom = trim((string) ($data['from'] ?? ''));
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

        $waMessageId = (string) ($data['wa_message_id'] ?? '');
        if ($waMessageId !== '') {
            $alreadyExists = Message::query()
                ->where('device_id', $device->id)
                ->where('wa_message_id', $waMessageId)
                ->exists();
            if ($alreadyExists) {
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

        $msgType = (string) ($data['type'] ?? 'text');
        $mimeType = ! empty($data['mime_type']) ? (string) $data['mime_type'] : null;
        $filename = ! empty($data['filename']) ? basename((string) $data['filename']) : null;
        $mediaDisk = null;
        $mediaPath = null;

        if (! empty($data['media_base64']) && is_string($data['media_base64'])) {
            $decoded = base64_decode($data['media_base64'], true);
            if ($decoded !== false && $decoded !== '') {
                $ext = match (true) {
                    $filename !== null && pathinfo($filename, PATHINFO_EXTENSION) !== '' => strtolower(pathinfo($filename, PATHINFO_EXTENSION)),
                    $msgType === 'sticker' => 'webp',
                    $mimeType === 'image/png' => 'png',
                    $mimeType === 'image/jpeg' => 'jpg',
                    $mimeType === 'image/webp' => 'webp',
                    $mimeType === 'image/gif' => 'gif',
                    $mimeType === 'application/pdf' => 'pdf',
                    default => 'bin',
                };
                $mediaDisk = 'local';
                $mediaPath = 'wa-inbound/' . now()->format('Y-m-d') . '/' . Str::ulid() . '.' . $ext;
                Storage::disk($mediaDisk)->put($mediaPath, $decoded);
                if (! $filename) {
                    $filename = ($msgType === 'sticker' ? 'sticker' : 'media') . '.' . $ext;
                }
            }
        }

        $defaultLabel = match ($msgType) {
            'sticker' => '[Sticker]',
            'image' => '[Gambar]',
            'video' => '[Video]',
            'audio' => '[Audio]',
            default => $filename ? '[Media] ' . $filename : '[Media]',
        };
        $previewText = (string) (($data['text'] ?? '') !== '' ? $data['text'] : $defaultLabel);

        $groupName = ! empty($data['group_name']) ? trim((string) $data['group_name']) : null;
        $senderDisplayName = trim((string) ($data['push_name'] ?? '')) ?: ($senderPhone ?: $contact?->name);

        $conversation = Conversation::query()->firstOrCreate(
            [
                'tenant_id' => $device->tenant_id,
                'device_id' => $device->id,
                'phone_number' => $conversationKey,
            ],
            [
                'is_group' => $isGroup,
                'contact_id' => $contact?->id,
                'contact_name' => $isGroup ? ($groupName ?: $conversationKey) : ($data['push_name'] ?? $contact?->name),
                'status' => 'open',
                'unread_count' => 0,
            ],
        );

        $conversationName = $isGroup
            ? ($groupName ?: $conversation->contact_name ?: $conversationKey)
            : ($data['push_name'] ?? $contact?->name ?? $conversation->contact_name);

        $conversation->forceFill([
            'is_group' => $isGroup,
            'contact_id' => $conversation->contact_id ?? $contact?->id,
            'contact_name' => $conversationName,
            'status' => 'open',
            'resolved_at' => null,
            'unread_count' => $conversation->unread_count + 1,
            'last_message_preview' => Str::limit($isGroup && $senderDisplayName ? "{$senderDisplayName}: {$previewText}" : $previewText, 240),
            'last_message_direction' => 'inbound',
            'last_message_at' => $receivedAt,
        ])->save();

        $message = Message::query()->create([
            'tenant_id' => $device->tenant_id,
            'device_id' => $device->id,
            'contact_id' => $contact?->id,
            'conversation_id' => $conversation->id,
            'direction' => 'inbound',
            'phone_number' => $conversationKey,
            'sender_name' => $senderDisplayName,
            'type' => $msgType,
            'body' => $data['text'] ?? null,
            'media_disk' => $mediaDisk,
            'media_path' => $mediaPath,
            'media_mime' => $mimeType,
            'media_filename' => $filename,
            'wa_message_id' => $waMessageId ?: null,
            'status' => 'received',
            'source' => 'inbound',
            'created_at' => $receivedAt,
        ]);

        if ($device->wantsWebhookEvent('message.received')) {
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
}
