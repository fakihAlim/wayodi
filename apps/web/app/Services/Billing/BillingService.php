<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BillingService
{
    public function __construct(
        protected XenditGatewayDriver $xendit,
    ) {
    }

    public function activateFreePlan(Tenant $tenant, Plan $plan): Subscription
    {
        if ((int) $plan->price_monthly > 0) {
            throw new InvalidArgumentException('Paket berbayar harus dibayar melalui invoice Xendit.');
        }

        return DB::transaction(function () use ($tenant, $plan): Subscription {
            return Subscription::query()->updateOrCreate(
                ['tenant_id' => $tenant->id],
                [
                    'plan_id' => $plan->id,
                    'status' => 'active',
                    'starts_at' => now(),
                    'expires_at' => null,
                    'messages_used' => 0,
                    'period_resets_at' => now()->addMonth(),
                ],
            );
        });
    }

    public function createXenditInvoice(Tenant $tenant, Plan $plan, ?string $payerEmail = null, ?string $redirectUrl = null): Invoice
    {
        if ((int) $plan->price_monthly <= 0) {
            throw new InvalidArgumentException('Gunakan aktivasi gratis untuk paket Rp 0.');
        }

        $invoiceNumber = 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        $durationSec = max(300, (int) config('wagateway.xendit.invoice_duration', 86400));

        $invoice = Invoice::query()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'invoice_number' => $invoiceNumber,
            'amount' => (int) $plan->price_monthly,
            'currency' => (string) config('wagateway.xendit.currency', 'IDR'),
            'payment_gateway' => 'xendit',
            'status' => 'pending',
            'expires_at' => now()->addSeconds($durationSec),
            'metadata' => [
                'plan_slug' => $plan->slug,
                'plan_name' => $plan->name,
            ],
        ]);

        $invoice->setRelation('plan', $plan);

        try {
            $checkout = $this->xendit->createCheckout($invoice, array_filter([
                'payer_email' => $payerEmail,
                'success_redirect_url' => $redirectUrl,
                'failure_redirect_url' => $redirectUrl,
            ]));

            $invoice->update([
                'gateway_reference' => $checkout['reference'],
                'payment_url' => $checkout['payment_url'],
                'metadata' => array_merge($invoice->metadata ?? [], [
                    'xendit_invoice_id' => $checkout['reference'],
                ]),
            ]);

            return $invoice->fresh();
        } catch (\Throwable $e) {
            $invoice->update([
                'status' => 'failed',
                'metadata' => array_merge($invoice->metadata ?? [], [
                    'error' => $e->getMessage(),
                ]),
            ]);
            throw $e;
        }
    }

    public function markInvoicePaid(Invoice $invoice, array $webhookData = []): Subscription
    {
        return DB::transaction(function () use ($invoice, $webhookData): Subscription {
            /** @var Invoice $locked */
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            $existingSub = Subscription::query()->where('tenant_id', $locked->tenant_id)->first();
            if ($locked->status === 'paid' && $existingSub) {
                return $existingSub;
            }

            $locked->update([
                'status' => 'paid',
                'paid_at' => now(),
                'metadata' => array_merge($locked->metadata ?? [], [
                    'xendit_status' => $webhookData['status'] ?? 'PAID',
                    'payment_method' => $webhookData['payment_method'] ?? null,
                    'payment_channel' => $webhookData['payment_channel'] ?? null,
                ]),
            ]);

            $isSamePlanActive = $existingSub
                && $existingSub->plan_id === $locked->plan_id
                && $existingSub->isCurrentlyActive()
                && $existingSub->expires_at !== null;

            $newExpiresAt = $isSamePlanActive
                ? $existingSub->expires_at->copy()->addMonth()
                : now()->addMonth();

            return Subscription::query()->updateOrCreate(
                ['tenant_id' => $locked->tenant_id],
                [
                    'plan_id' => $locked->plan_id,
                    'status' => 'active',
                    'starts_at' => $isSamePlanActive ? $existingSub->starts_at : now(),
                    'expires_at' => $newExpiresAt,
                    'messages_used' => $isSamePlanActive ? $existingSub->messages_used : 0,
                    'period_resets_at' => now()->addMonth(),
                ],
            );
        });
    }
}
