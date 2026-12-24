<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasUlids;

    protected $fillable = [
        'tenant_id',
        'device_id',
        'contact_id',
        'phone_number',
        'is_group',
        'auto_download_media',
        'is_pinned',
        'is_archived',
        'is_muted',
        'labels',
        'contact_name',
        'assigned_user_id',
        'status',
        'unread_count',
        'last_message_preview',
        'last_message_direction',
        'last_message_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'auto_download_media' => 'boolean',
            'is_pinned' => 'boolean',
            'is_archived' => 'boolean',
            'is_muted' => 'boolean',
            'labels' => 'array',
            'unread_count' => 'integer',
            'last_message_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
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

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
