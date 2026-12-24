<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Device;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use InvalidArgumentException;
use function Illuminate\Support\defer;

class InboxService
{
    public function __construct(
        protected MessageDispatcher $dispatcher,
    ) {
    }

    public function reply(
        Conversation $conversation,
        User $agent,
        string $text,
        ?string $mediaUrl = null,
        ?UploadedFile $attachment = null,
        array $replyMeta = [],
    ): Message {
        $trimmedText = trim($text);
        $trimmedMediaUrl = $mediaUrl !== null ? trim($mediaUrl) : null;

        if ($trimmedText === '' && empty($trimmedMediaUrl) && ! $attachment) {
            throw new InvalidArgumentException('Isi pesan, lampiran file, atau URL media tidak boleh kosong.');
        }

        $device = $conversation->device;
        if (! $device) {
            throw new InvalidArgumentException('Perangkat WhatsApp untuk percakapan ini tidak ditemukan.');
        }

        $msgType = 'text';
        if ($attachment instanceof UploadedFile) {
            $mime = strtolower((string) $attachment->getMimeType());
            $msgType = match (true) {
                str_starts_with($mime, 'image/') => 'image',
                str_starts_with($mime, 'video/') => 'video',
                str_starts_with($mime, 'audio/') => 'audio',
                default => 'document',
            };
        } elseif (! empty($trimmedMediaUrl)) {
            $pathOnly = strtolower((string) parse_url($trimmedMediaUrl, PHP_URL_PATH));
            $msgType = preg_match('/\.(jpg|jpeg|png|gif|webp)$/', $pathOnly) ? 'image' : 'document';
        }

        $metadata = array_filter([
            'reply_message_id' => $replyMeta['reply_message_id'] ?? null,
            'reply_sender' => $replyMeta['reply_sender'] ?? null,
            'reply_text' => $replyMeta['reply_text'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $message = $this->dispatcher->queueOutbound($device, [
            'to' => $conversation->phone_number,
            'type' => $msgType,
            'text' => $trimmedText !== '' ? $trimmedText : null,
            'media_url' => ! empty($trimmedMediaUrl) ? $trimmedMediaUrl : null,
            'file' => $attachment,
            'source' => 'inbox',
            'conversation_id' => $conversation->id,
            'user_id' => $agent->id,
            'metadata' => $metadata !== [] ? $metadata : null,
            'options' => [
                'typing' => (bool) $device->simulate_typing,
            ],
        ]);

        $preview = $trimmedText !== ''
            ? $trimmedText
            : ($attachment ? '[Lampiran] ' . $attachment->getClientOriginalName() : '[Media] ' . $trimmedMediaUrl);

        $conversation->update([
            'unread_count' => 0,
            'assigned_user_id' => $conversation->assigned_user_id ?? $agent->id,
            'status' => $conversation->status === 'resolved' ? 'open' : $conversation->status,
            'resolved_at' => $conversation->status === 'resolved' ? null : $conversation->resolved_at,
            'last_message_preview' => Str::limit($preview, 240),
            'last_message_direction' => 'outbound',
            'last_message_at' => now(),
        ]);

        return $message;
    }

    public function assign(Conversation $conversation, ?int $userId): void
    {
        $conversation->update([
            'assigned_user_id' => $userId,
        ]);
    }

    public function updateStatus(Conversation $conversation, string $status): void
    {
        if (! in_array($status, ['open', 'pending', 'resolved'], true)) {
            throw new InvalidArgumentException('Status percakapan tidak valid.');
        }

        $conversation->update([
            'status' => $status,
            'resolved_at' => $status === 'resolved' ? now() : null,
            'unread_count' => $status === 'resolved' ? 0 : $conversation->unread_count,
        ]);
    }

    public function markAsRead(Conversation $conversation): void
    {
        if ($conversation->unread_count <= 0) {
            return;
        }

        $conversation->update(['unread_count' => 0]);

        $conversationId = $conversation->id;
        $deviceId = $conversation->device_id;
        $phoneNumber = $conversation->phone_number;

        // Defer read receipt sync until after the HTTP response finishes so inbox stays instant.
        defer(function () use ($conversationId, $deviceId, $phoneNumber): void {
            try {
                $device = Device::query()->with('waNode')->find($deviceId);
                if (! $device || $device->status !== 'connected') {
                    return;
                }

                $unreadWaIds = Message::query()
                    ->where('conversation_id', $conversationId)
                    ->where('direction', 'inbound')
                    ->whereNotNull('wa_message_id')
                    ->orderByDesc('created_at')
                    ->limit(5)
                    ->pluck('wa_message_id')
                    ->filter()
                    ->values()
                    ->all();

                if ($unreadWaIds !== []) {
                    app(WaEngineClient::class)->markRead($device, $phoneNumber, $unreadWaIds, null, 2);
                }
            } catch (\Throwable) {
                // Ignore receipt sync failures so inbox selection remains snappy.
            }
        });
    }

    public function react(Message $message, string $emoji): void
    {
        $device = $message->device;
        if (! $device || empty($message->wa_message_id)) {
            throw new InvalidArgumentException('Pesan belum memiliki ID WhatsApp untuk diberi reaksi.');
        }

        app(WaEngineClient::class)->reactMessage(
            device: $device,
            waMessageId: $message->wa_message_id,
            to: $message->phone_number,
            reaction: $emoji,
            fromMe: $message->direction === 'outbound',
        );

        $meta = is_array($message->metadata) ? $message->metadata : [];
        $reactions = is_array($meta['reactions'] ?? null) ? $meta['reactions'] : [];
        if ($emoji === '') {
            unset($reactions['me']);
        } else {
            $reactions['me'] = $emoji;
        }
        $meta['reactions'] = $reactions;
        $message->update(['metadata' => $meta]);
    }

    public function edit(Message $message, string $newText): void
    {
        $trimmed = trim($newText);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Isi pesan edit tidak boleh kosong.');
        }

        $device = $message->device;
        if (! $device || empty($message->wa_message_id)) {
            throw new InvalidArgumentException('Pesan belum memiliki ID WhatsApp untuk diedit.');
        }

        app(WaEngineClient::class)->editMessage($device, $message->wa_message_id, $message->phone_number, $trimmed);

        $meta = is_array($message->metadata) ? $message->metadata : [];
        if (! isset($meta['original_body'])) {
            $meta['original_body'] = $message->body;
        }
        $meta['edited'] = true;
        $meta['edited_at'] = now()->toIso8601String();
        $history = is_array($meta['edit_history'] ?? null) ? $meta['edit_history'] : [];
        if ($message->body !== null && $message->body !== '' && $message->body !== $trimmed) {
            $history[] = [
                'body' => $message->body,
                'replaced_at' => $meta['edited_at'],
            ];
            $meta['edit_history'] = array_slice($history, -20);
        }

        $message->update([
            'body' => $trimmed,
            'is_edited' => true,
            'metadata' => $meta,
        ]);
    }

    public function addInternalNote(Conversation $conversation, User $agent, string $text): Message
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Catatan internal tidak boleh kosong.');
        }

        return Message::query()->create([
            'tenant_id' => $conversation->tenant_id,
            'device_id' => $conversation->device_id,
            'contact_id' => $conversation->contact_id,
            'conversation_id' => $conversation->id,
            'user_id' => $agent->id,
            'direction' => 'outbound',
            'phone_number' => $conversation->phone_number,
            'sender_name' => $agent->name,
            'type' => 'text',
            'body' => $trimmed,
            'status' => 'sent',
            'is_internal_note' => true,
            'source' => 'internal_note',
            'sent_at' => now(),
        ]);
    }

    public function markAsUnread(Conversation $conversation): void
    {
        $conversation->update([
            'unread_count' => max(1, (int) $conversation->unread_count),
        ]);
    }

    public function sendSpecial(
        Conversation $conversation,
        User $agent,
        string $type,
        array $metadata,
        string $preview,
    ): Message {
        $device = $conversation->device;
        if (! $device) {
            throw new InvalidArgumentException('Perangkat WhatsApp untuk percakapan ini tidak ditemukan.');
        }

        $message = $this->dispatcher->queueOutbound($device, [
            'to' => $conversation->phone_number,
            'type' => $type,
            'text' => $preview,
            'source' => 'inbox',
            'conversation_id' => $conversation->id,
            'user_id' => $agent->id,
            'metadata' => $metadata,
            'options' => [
                'typing' => (bool) $device->simulate_typing,
            ],
        ]);

        $conversation->update([
            'unread_count' => 0,
            'assigned_user_id' => $conversation->assigned_user_id ?? $agent->id,
            'status' => $conversation->status === 'resolved' ? 'open' : $conversation->status,
            'resolved_at' => $conversation->status === 'resolved' ? null : $conversation->resolved_at,
            'last_message_preview' => Str::limit($preview, 240),
            'last_message_direction' => 'outbound',
            'last_message_at' => now(),
        ]);

        return $message;
    }

    public function revoke(Message $message, string $revokedBy = 'inbox'): void
    {
        $device = $message->device;
        if (! $device || empty($message->wa_message_id)) {
            throw new InvalidArgumentException('Pesan belum memiliki ID WhatsApp untuk dihapus.');
        }

        app(WaEngineClient::class)->revokeMessage($device, $message->wa_message_id, $message->phone_number);

        $message->update([
            'is_revoked' => true,
            'revoked_at' => now(),
            'revoked_by' => $revokedBy,
        ]);
    }

    public function syncChatHistory(Conversation $conversation, int $count = 50): array
    {
        $device = $conversation->device;
        if (! $device) {
            throw new InvalidArgumentException('Perangkat WhatsApp untuk percakapan ini tidak ditemukan.');
        }
        $device->loadMissing('waNode');
        if ($device->status !== 'connected') {
            throw new InvalidArgumentException('Perangkat WhatsApp harus dalam status terhubung untuk sync pesan.');
        }

        $oldest = Message::query()
            ->where('tenant_id', $conversation->tenant_id)
            ->where('device_id', $conversation->device_id)
            ->where(function ($q) use ($conversation): void {
                $q->where('conversation_id', $conversation->id)
                    ->orWhere('phone_number', $conversation->phone_number);
            })
            ->whereNotNull('wa_message_id')
            ->where('wa_message_id', '!=', '')
            ->orderBy('created_at')
            ->orderBy('id')
            ->first();

        if (! $oldest || ! $oldest->created_at) {
            throw new InvalidArgumentException('Belum ada pesan dengan ID WhatsApp pada chat ini sebagai titik awal sinkronisasi.');
        }

        $clampedCount = max(1, min(500, $count));
        $result = app(WaEngineClient::class)->requestChatHistory(
            device: $device,
            chatJid: $conversation->phone_number,
            anchorMessageId: (string) $oldest->wa_message_id,
            anchorIsFromMe: $oldest->direction === 'outbound',
            anchorTimestamp: (int) $oldest->created_at->timestamp,
            count: $clampedCount,
        );

        $tz = (string) config('wagateway.display_timezone', 'Asia/Jakarta');
        $result['anchor_label'] = $oldest->created_at->copy()->timezone($tz)->format('d M Y, H:i');

        return $result;
    }
}
