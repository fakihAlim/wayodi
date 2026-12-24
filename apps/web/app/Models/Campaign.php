<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use HasUlids;

    protected $fillable = [
        'tenant_id',
        'device_id',
        'created_by',
        'name',
        'type',
        'message_template',
        'media_disk',
        'media_path',
        'media_url',
        'media_filename',
        'media_mime',
        'delay_seconds',
        'jitter_max_sec',
        'simulate_typing',
        'status',
        'scheduled_at',
        'send_window_start',
        'send_window_end',
        'started_at',
        'completed_at',
        'total_recipients',
        'sent_count',
        'failed_count',
    ];

    protected function casts(): array
    {
        return [
            'delay_seconds' => 'integer',
            'jitter_max_sec' => 'integer',
            'simulate_typing' => 'boolean',
            'scheduled_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'total_recipients' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(CampaignRecipient::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
