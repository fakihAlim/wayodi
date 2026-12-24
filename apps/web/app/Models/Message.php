<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasUlids;

    public const STATUS_RANKS = [
        'queued' => 1,
        'processing' => 2,
        'sent' => 3,
        'delivered' => 4,
        'read' => 5,
        'failed' => 99,
        'received' => 10,
    ];

    protected $fillable = [
        'tenant_id',
        'device_id',
        'contact_id',
        'campaign_id',
        'conversation_id',
        'user_id',
        'direction',
        'phone_number',
        'sender_name',
        'type',
        'body',
        'media_disk',
        'media_path',
        'media_url',
        'media_filename',
        'media_mime',
        'wa_message_id',
        'status',
        'is_revoked',
        'is_internal_note',
        'is_edited',
        'revoked_at',
        'revoked_by',
        'error_message',
        'source',
        'metadata',
        'quota_reserved',
        'queued_at',
        'sent_at',
        'delivered_at',
        'read_at',
        'failed_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'quota_reserved' => 'boolean',
            'is_revoked' => 'boolean',
            'is_internal_note' => 'boolean',
            'is_edited' => 'boolean',
            'revoked_at' => 'datetime',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function canTransitionTo(string $newStatus): bool
    {
        $currentRank = self::STATUS_RANKS[$this->status] ?? 0;
        $nextRank = self::STATUS_RANKS[$newStatus] ?? 0;

        if ($this->status === 'failed' || $this->status === 'read') {
            return false;
        }

        return $nextRank >= $currentRank;
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasMedia(): bool
    {
        return ! empty($this->media_path) || ! empty($this->media_url);
    }

    public function isSticker(): bool
    {
        return $this->type === 'sticker';
    }

    public function isImage(): bool
    {
        if ($this->type === 'image' || $this->type === 'sticker') {
            return true;
        }

        if ($this->media_mime && str_starts_with(strtolower($this->media_mime), 'image/')) {
            return true;
        }

        $candidate = strtolower((string) ($this->media_filename ?: $this->media_url ?: ''));
        $pathOnly = (string) parse_url($candidate, PHP_URL_PATH);

        return (bool) preg_match('/\.(jpg|jpeg|png|gif|webp)$/', $pathOnly);
    }

    public function getMediaPreviewUrl(): ?string
    {
        if (! empty($this->media_path)) {
            return route('messages.media', ['message' => $this->id]);
        }

        if (is_array($this->metadata) && ! empty($this->metadata['media_node_id'])) {
            return route('messages.media', ['message' => $this->id]);
        }

        return ! empty($this->media_url) ? $this->media_url : null;
    }
}
