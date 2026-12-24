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

    public function ensureCanSendMedia(Tenant $tenant, string $type): void
    {
        if (! (bool) config('wagateway.enforce_plan_features', true)) {
            return;
        }

        if (! in_array(strtolower($type), ['image', 'document', 'video', 'audio', 'sticker'], true)) {
            return;
        }

        $subscription = $this->ensureActiveSubscription($tenant);
        $plan = $subscription->plan;
        if (! $plan || $plan->slug === 'internal-unlimited') {
            return;
        }

        $features = is_array($plan->features) ? $plan->features : [];
        if (array_key_exists('media_send', $features) && ! (bool) $features['media_send']) {
            throw new QuotaExceededException("Paket '{$plan->name}' hanya mendukung pengiriman teks (Text Only). Silakan upgrade paket untuk mengirim media/dokumen.");
        }
    }

    public function ensureCanAddCsAgent(Tenant $tenant): void
    {
        if (! (bool) config('wagateway.enforce_plan_features', true)) {
            return;
        }

        $subscription = $this->ensureActiveSubscription($tenant);
        $plan = $subscription->plan;
        if (! $plan || $plan->slug === 'internal-unlimited') {
            return;
        }

        $features = is_array($plan->features) ? $plan->features : [];
        if (! array_key_exists('max_cs_agents', $features) || $features['max_cs_agents'] === null) {
            return;
        }

        $maxAgents = max(0, (int) $features['max_cs_agents']);
        $currentAgents = $tenant->users()->where('users.id', '!=', $tenant->owner_id)->count();
        if ($currentAgents >= $maxAgents) {
            throw new QuotaExceededException("Batas maksimal CS Agent ({$maxAgents} agen) pada paket '{$plan->name}' telah tercapai.");
        }
    }

    public function ensureCanUseAutoreplySpreadsheet(Tenant $tenant): void
    {
        if (! (bool) config('wagateway.enforce_plan_features', true)) {
            return;
        }

        $subscription = $this->ensureActiveSubscription($tenant);
        $plan = $subscription->plan;
        if (! $plan || $plan->slug === 'internal-unlimited') {
            return;
        }

        $features = is_array($plan->features) ? $plan->features : [];
        if (array_key_exists('autoreply_spreadsheet', $features) && ! (bool) $features['autoreply_spreadsheet']) {
            throw new QuotaExceededException("Fitur autoreply Google Sheets tidak tersedia pada paket '{$plan->name}'.");
        }
    }

    /**
     * Atomically reserves 1 outbound message quota if the tenant's plan has a monthly cap.
     * Returns true if a finite quota slot was reserved (so failures can refund it).
     */
    public function reserveOutboundMessage(Tenant $tenant): bool
    {
        return $this->reserveOutboundBatch($tenant, 1);
    }

    /**
     * Atomically reserves multiple outbound message quota slots in a single update.
     * Returns true if finite quota slots were reserved (so failures can refund them).
     */
    public function reserveOutboundBatch(Tenant $tenant, int $count): bool
    {
        if ($count <= 0) {
            return false;
        }

        $subscription = $this->ensureActiveSubscription($tenant);
        $limit = $subscription->plan?->monthly_message_limit;

        if ($limit === null) {
            return false; // Unlimited plan
        }

        if ($count > $limit) {
            throw new QuotaExceededException("Kuota pengiriman pesan bulanan ({$limit} pesan) tidak mencukupi untuk {$count} penerima.");
        }

        $updated = DB::table('subscriptions')
            ->where('id', $subscription->id)
            ->where('messages_used', '<=', $limit - $count)
            ->increment('messages_used', $count);

        if ($updated === 0) {
            $remaining = max(0, $limit - (int) DB::table('subscriptions')->where('id', $subscription->id)->value('messages_used'));
            $message = $count === 1
                ? "Kuota pengiriman pesan bulanan ({$limit} pesan) telah habis."
                : "Sisa kuota pengiriman pesan bulanan ({$remaining} pesan) tidak mencukupi untuk {$count} penerima.";

            throw new QuotaExceededException($message);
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
