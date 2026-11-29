<?php

namespace App\Services;

use App\Exceptions\QuotaExceededException;
use App\Models\Message;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class QuotaGuardService
{
    public function ensureActiveSubscription(Tenant $tenant): Subscription
    {
        if (! $tenant->is_active) {
            throw new QuotaExceededException('Workspace akun ini sedang dinonaktifkan.');
        }

        /** @var Subscription|null $subscription */
        $subscription = $tenant->subscription()->with('plan')->first();

        if (! $subscription || ! $subscription->isCurrentlyActive()) {
            throw new QuotaExceededException('Paket langganan tidak aktif atau sudah kedaluwarsa.');
        }

        $this->resetPeriodIfDue($subscription);

        return $subscription;
    }

    public function ensureCanCreateDevice(Tenant $tenant): void
    {
        $subscription = $this->ensureActiveSubscription($tenant);
        $maxDevices = $subscription->plan?->max_devices;

        if ($maxDevices !== null && $tenant->devices()->count() >= $maxDevices) {
            throw new QuotaExceededException("Batas maksimal perangkat ({$maxDevices} nomor) pada paket Anda telah tercapai.");
        }
    }

    public function ensureCanCreateContact(Tenant $tenant, int $addingCount = 1): void
    {
        $subscription = $this->ensureActiveSubscription($tenant);
        $maxContacts = $subscription->plan?->max_contacts;

        if ($maxContacts !== null && ($tenant->contacts()->count() + $addingCount) > $maxContacts) {
            throw new QuotaExceededException("Batas maksimal penyimpanan kontak ({$maxContacts}) pada paket Anda telah tercapai.");
        }
    }

    /**
     * Atomically reserves 1 outbound message quota if the tenant's plan has a monthly cap.
     * Returns true if a finite quota slot was reserved (so failures can refund it).
     */
    public function reserveOutboundMessage(Tenant $tenant): bool
    {
        $subscription = $this->ensureActiveSubscription($tenant);
        $limit = $subscription->plan?->monthly_message_limit;

        if ($limit === null) {
            return false; // Unlimited plan
        }

        $updated = DB::table('subscriptions')
            ->where('id', $subscription->id)
            ->where('messages_used', '<', $limit)
            ->increment('messages_used');

        if ($updated === 0) {
            throw new QuotaExceededException("Kuota pengiriman pesan bulanan ({$limit} pesan) telah habis.");
        }

        return true;
    }

    public function refundOutboundMessage(Message $message): void
    {
        if (! $message->quota_reserved) {
            return;
        }

        DB::transaction(function () use ($message): void {
            $locked = Message::query()->whereKey($message->id)->lockForUpdate()->first();
            if (! $locked || ! $locked->quota_reserved) {
                return;
            }

            DB::table('subscriptions')
                ->where('tenant_id', $locked->tenant_id)
                ->where('messages_used', '>', 0)
                ->decrement('messages_used');

            $locked->update(['quota_reserved' => false]);
        });
    }

    protected function resetPeriodIfDue(Subscription $subscription): void
    {
        if ($subscription->period_resets_at !== null && $subscription->period_resets_at->isPast()) {
            $subscription->update([
                'messages_used' => 0,
                'period_resets_at' => now()->addMonth(),
            ]);
        }
    }
}
