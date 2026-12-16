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

    protected function handleInboundMessage(Device $device, array $data): void
    {
        $senderPhone = PhoneNormalizer::normalize((string) ($data['from'] ?? ''));
        if ($senderPhone === null) {
            return;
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

        $contact = Contact::query()
            ->where('tenant_id', $device->tenant_id)
            ->where('phone_number', $senderPhone)
            ->first();

        $receivedAt = ! empty($data['received_at'])
            ? Carbon::createFromTimestamp((int) $data['received_at'])
            : now();

        $previewText = (string) ($data['text'] ?? ($data['filename'] ? '[Media] ' . $data['filename'] : '[Media]'));

        $conversation = Conversation::query()->firstOrCreate(
            [
                'tenant_id' => $device->tenant_id,
                'device_id' => $device->id,
                'phone_number' => $senderPhone,
            ],
            [
                'contact_id' => $contact?->id,
                'contact_name' => $data['push_name'] ?? $contact?->name,
                'status' => 'open',
                'unread_count' => 0,
            ],
        );

        $conversation->forceFill([
            'contact_id' => $conversation->contact_id ?? $contact?->id,
            'contact_name' => $data['push_name'] ?? $contact?->name ?? $conversation->contact_name,
            'status' => 'open',
            'resolved_at' => null,
            'unread_count' => $conversation->unread_count + 1,
            'last_message_preview' => Str::limit($previewText, 240),
            'last_message_direction' => 'inbound',
            'last_message_at' => $receivedAt,
        ])->save();

        $message = Message::query()->create([
            'tenant_id' => $device->tenant_id,
            'device_id' => $device->id,
            'contact_id' => $contact?->id,
            'conversation_id' => $conversation->id,
            'direction' => 'inbound',
            'phone_number' => $senderPhone,
            'sender_name' => $data['push_name'] ?? $contact?->name,
            'type' => (string) ($data['type'] ?? 'text'),
            'body' => $data['text'] ?? null,
            'media_mime' => $data['mime_type'] ?? null,
            'media_filename' => $data['filename'] ?? null,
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
                    'from' => $senderPhone,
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
