<?php

namespace App\Models;

use App\Services\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'phone_number',
        'is_wa_registered',
        'auto_download_media',
        'is_opted_out',
        'opted_out_at',
        'wa_verified_at',
        'custom_attributes',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_wa_registered' => 'boolean',
            'auto_download_media' => 'boolean',
            'is_opted_out' => 'boolean',
            'opted_out_at' => 'datetime',
            'wa_verified_at' => 'datetime',
            'custom_attributes' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Contact $contact): void {
            if (! empty($contact->phone_number)) {
                $normalized = PhoneNormalizer::normalize($contact->phone_number);
                if ($normalized !== null) {
                    $contact->phone_number = $normalized;
                }
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(ContactGroup::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
