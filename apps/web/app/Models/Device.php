<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Device extends Model
{
    use HasUlids;

    protected $fillable = [
        'tenant_id',
        'wa_node_id',
        'name',
        'phone_number',
        'wa_jid',
        'push_name',
        'api_token_prefix',
        'api_token_hash',
        'api_token_encrypted',
        'status',
        'last_qr_code',
        'last_pairing_code',
        'min_delay_sec',
        'max_delay_sec',
        'simulate_typing',
        'webhook_url',
        'webhook_secret',
        'webhook_events',
        'last_connected_at',
        'last_disconnected_reason',
    ];

    protected $hidden = [
        'api_token_hash',
        'api_token_encrypted',
        'webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'api_token_encrypted' => 'encrypted',
            'min_delay_sec' => 'integer',
            'max_delay_sec' => 'integer',
            'simulate_typing' => 'boolean',
            'webhook_events' => 'array',
            'last_connected_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Device $device): void {
            if (empty($device->wa_node_id)) {
                $device->wa_node_id = WaNode::pickAvailableNode()?->id;
            }
            if (empty($device->api_token_hash)) {
                $device->assignFreshApiToken();
            }
            if (empty($device->webhook_secret)) {
                $device->webhook_secret = 'whsec_' . Str::random(32);
            }
            if ($device->webhook_events === null) {
                $device->webhook_events = ['message.received', 'message.status', 'device.status'];
            }
        });
    }

    public function assignFreshApiToken(): string
    {
        $plain = 'wag_' . Str::random(40);
        $this->api_token_prefix = substr($plain, 0, 12);
        $this->api_token_hash = hash('sha256', $plain);
        $this->api_token_encrypted = $plain;

        return $plain;
    }

    public function revealApiToken(): string
    {
        return (string) $this->api_token_encrypted;
    }

    public static function findByPlainToken(string $plainToken): ?self
    {
        if ($plainToken === '') {
            return null;
        }

        return static::query()
            ->with(['tenant.subscription.plan', 'waNode'])
            ->where('api_token_hash', hash('sha256', $plainToken))
            ->first();
    }

    public function wantsWebhookEvent(string $event): bool
    {
        if (empty($this->webhook_url)) {
            return false;
        }

        $events = $this->webhook_events ?? [];

        return in_array($event, $events, true);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function waNode(): BelongsTo
    {
        return $this->belongsTo(WaNode::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function webhookDeliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }
}
