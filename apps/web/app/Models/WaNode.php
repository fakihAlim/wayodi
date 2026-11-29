<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaNode extends Model
{
    protected $fillable = [
        'code',
        'name',
        'base_url',
        'secret_key',
        'max_sessions',
        'active_sessions_count',
        'status',
        'memory_mb',
        'last_seen_at',
    ];

    protected $hidden = [
        'secret_key',
    ];

    protected function casts(): array
    {
        return [
            'secret_key' => 'encrypted',
            'max_sessions' => 'integer',
            'active_sessions_count' => 'integer',
            'memory_mb' => 'float',
            'last_seen_at' => 'datetime',
        ];
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public static function pickAvailableNode(): ?self
    {
        return static::query()
            ->where('status', 'online')
            ->whereColumn('active_sessions_count', '<', 'max_sessions')
            ->orderBy('active_sessions_count')
            ->first()
            ?? static::query()->orderBy('id')->first();
    }
}
