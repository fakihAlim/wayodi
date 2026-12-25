<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'price_monthly',
        'max_devices',
        'monthly_message_limit',
        'max_contacts',
        'media_retention_days',
        'features',
        'is_public',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'integer',
            'max_devices' => 'integer',
            'monthly_message_limit' => 'integer',
            'max_contacts' => 'integer',
            'media_retention_days' => 'integer',
            'features' => 'array',
            'is_public' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function hasFeature(string $feature): bool
    {
        return (bool) data_get($this->features, $feature, false);
    }

    public function shouldAppendWatermark(): bool
    {
        if ($this->slug === 'watermark') {
            return true;
        }

        $features = is_array($this->features) ? $this->features : [];

        return array_key_exists('remove_watermark', $features) && ! (bool) $features['remove_watermark'];
    }
}
