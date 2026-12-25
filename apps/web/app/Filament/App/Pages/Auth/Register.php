<?php

namespace App\Filament\App\Pages\Auth;

use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;

class Register extends BaseRegister
{
    public bool $submittedPendingApproval = false;

    public function register(): ?RegistrationResponse
    {
        if (! (bool) config('wagateway.require_admin_approval', true)) {
            return parent::register();
        }

        try {
            $this->rateLimit(3);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        if ($this->isRegisterRateLimited($this->data['email'] ?? '')) {
            return null;
        }

        $user = $this->wrapInDatabaseTransaction(function (): Model {
            $this->callHook('beforeValidate');

            $data = $this->form->getState();

            $this->callHook('afterValidate');

            $data = $this->mutateFormDataBeforeRegister($data);

            $this->callHook('beforeRegister');

            $user = $this->handleRegistration($data);

            $this->form->model($user)->saveRelationships();

            $this->callHook('afterRegister');

            return $user;
        });

        event(new Registered($user));

        $this->submittedPendingApproval = true;
        $this->form->fill();

        Notification::make()
            ->title('Pendaftaran Berhasil Dikirim')
            ->body('Akun Anda menunggu verifikasi dan penetapan paket oleh Super Admin sebelum dapat digunakan.')
            ->success()
            ->persistent()
            ->send();

        return null;
    }

    protected function mutateFormDataBeforeRegister(#[SensitiveParameter] array $data): array
    {
        if ((bool) config('wagateway.require_admin_approval', true)) {
            $data['is_active'] = false;
            $data['is_super_admin'] = false;
        }

        return $data;
    }

    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        /** @var User $user */
        $user = parent::handleRegistration($data);

        if ((bool) config('wagateway.require_admin_approval', true)) {
            /** @var Tenant|null $tenant */
            $tenant = $user->ownedTenants()->first();
            if ($tenant) {
                $tenant->update(['is_active' => false]);

                $defaultPlan = Plan::query()->where('slug', 'watermark')->first();
                $tenant->subscription()->updateOrCreate(
                    ['tenant_id' => $tenant->id],
                    [
                        'plan_id' => $defaultPlan?->id ?? $tenant->subscription?->plan_id,
                        'status' => 'pending_approval',
                        'starts_at' => now(),
                        'expires_at' => null,
                        'messages_used' => 0,
                        'period_resets_at' => now()->addMonth(),
                    ],
                );
            }

            AuditLog::record('user.registered_pending', $user, [
                'email' => $user->email,
                'name' => $user->name,
            ], $tenant?->id, $user->id);

            Filament::auth()->logout();
        }

        return $user;
    }
}
