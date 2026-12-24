<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuickReply extends Model
{
    protected $fillable = [
        'tenant_id',
        'shortcut',
        'title',
        'body',
    ];

    protected static function booted(): void
    {
        static::saving(function (QuickReply $reply): void {
            $shortcut = ltrim(trim(strtolower($reply->shortcut)), '/');
            $reply->shortcut = $shortcut;
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
