<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use InvalidArgumentException;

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

        $message = $this->dispatcher->queueOutbound($device, [
            'to' => $conversation->phone_number,
            'type' => $msgType,
            'text' => $trimmedText !== '' ? $trimmedText : null,
            'media_url' => ! empty($trimmedMediaUrl) ? $trimmedMediaUrl : null,
            'file' => $attachment,
            'source' => 'inbox',
            'conversation_id' => $conversation->id,
            'user_id' => $agent->id,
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
        if ($conversation->unread_count > 0) {
            $conversation->update(['unread_count' => 0]);
        }
    }
}
