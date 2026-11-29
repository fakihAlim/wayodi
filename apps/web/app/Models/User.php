<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasDefaultTenant;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

#[Fillable(['name', 'email', 'phone', 'password', 'is_super_admin', 'is_active', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasTenants, HasDefaultTenant
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'is_active' => true,
        'is_super_admin' => false,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Saat registrasi publik SaaS dibuka di Fase 2, setiap user baru otomatis
        // mendapatkan Workspace 1:1 dan paket Starter / Trial tanpa langkah manual.
        static::created(function (User $user): void {
            if ($user->tenants()->exists()) {
                return;
            }

            $tenant = Tenant::query()->create([
                'name' => $user->name . ' Workspace',
                'owner_id' => $user->id,
                'is_active' => true,
            ]);

            $tenant->users()->attach($user->id, ['role' => 'owner']);

            $defaultPlan = $user->is_super_admin
                ? Plan::query()->where('slug', 'internal-unlimited')->first()
                : Plan::query()->where('is_public', true)->where('is_active', true)->orderBy('price_monthly')->first();

            if ($defaultPlan) {
                Subscription::query()->create([
                    'tenant_id' => $tenant->id,
                    'plan_id' => $defaultPlan->id,
                    'status' => $user->is_super_admin ? 'active' : 'trialing',
                    'starts_at' => now(),
                    'expires_at' => $user->is_super_admin ? null : now()->addDays(7),
                    'messages_used' => 0,
                    'period_resets_at' => now()->addMonth(),
                ]);
            }
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($panel->getId() === 'admin') {
            return (bool) $this->is_super_admin;
        }

        return true;
    }

    public function getTenants(Panel $panel): array | Collection
    {
        return $this->tenants()->where('tenants.is_active', true)->get();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $this->tenants()
            ->whereKey($tenant->getKey())
            ->where('tenants.is_active', true)
            ->exists();
    }

    public function getDefaultTenant(Panel $panel): ?Model
    {
        return $this->tenants()->where('tenants.is_active', true)->first();
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function ownedTenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'owner_id');
    }
}
