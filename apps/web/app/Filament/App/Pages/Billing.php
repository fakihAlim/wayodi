<?php

namespace App\Filament\App\Pages;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\Billing\BillingService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Throwable;
use UnitEnum;

class Billing extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Paket Aktif';

    protected static ?string $title = 'Paket Aktif & Kuota';

    protected static string | UnitEnum | null $navigationGroup = 'Perangkat & Tim';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.app.pages.billing';

    public string $activeTab = 'summary';

    public function subscribe(int $planId, BillingService $billing): void
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return;
        }

        $plan = Plan::query()
            ->where('is_public', true)
            ->where('is_active', true)
            ->find($planId);

        if (! $plan) {
            Notification::make()->title('Paket tidak tersedia')->danger()->send();
            return;
        }

        try {
            if ((int) $plan->price_monthly === 0) {
                if ((bool) config('wagateway.require_admin_approval', true)) {
                    Notification::make()
                        ->title('Perubahan paket melalui Super Admin')
                        ->body('Saat ini paket ditetapkan oleh Super Admin setelah verifikasi. Hubungi administrator untuk mengubah paket.')
                        ->warning()
                        ->send();
                    return;
                }

                $billing->activateFreePlan($tenant, $plan);
                Notification::make()
                    ->title("Paket {$plan->name} aktif")
                    ->success()
                    ->send();
                return;
            }

            $invoice = $billing->createXenditInvoice(
                tenant: $tenant,
                plan: $plan,
                payerEmail: auth()->user()?->email,
                redirectUrl: static::getUrl(),
            );

            if (! empty($invoice->payment_url)) {
                $this->redirect($invoice->payment_url, navigate: false);
                return;
            }

            Notification::make()
                ->title("Invoice {$invoice->invoice_number} dibuat")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal memproses pembayaran')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getPlansProperty(): Collection
    {
        return Plan::query()
            ->where('is_public', true)
            ->where('is_active', true)
            ->orderBy('price_monthly')
            ->get();
    }

    public function getSubscriptionProperty()
    {
        return $this->getTenant()?->subscription()->with('plan')->first();
    }

    public function getInvoicesProperty(): Collection
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return collect();
        }

        return Invoice::query()
            ->with('plan')
            ->where('tenant_id', $tenant->id)
            ->latest('created_at')
            ->limit(25)
            ->get();
    }

    protected function getTenant(): ?Tenant
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();

        return $tenant;
    }
}
