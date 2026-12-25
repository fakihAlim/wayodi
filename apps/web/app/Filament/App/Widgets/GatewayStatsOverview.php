<?php

namespace App\Filament\App\Widgets;

use App\Models\Device;
use App\Models\Message;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GatewayStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '10s';

    protected function getStats(): array
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return [];
        }

        $totalDevices = Device::query()->where('tenant_id', $tenant->id)->count();
        $connectedDevices = Device::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'connected')
            ->count();

        $todayStart = now()->startOfDay();

        $sentToday = Message::query()
            ->where('tenant_id', $tenant->id)
            ->where('direction', 'outbound')
            ->where('created_at', '>=', $todayStart)
            ->whereIn('status', ['sent', 'delivered', 'read'])
            ->count();

        $deliveredOrReadToday = Message::query()
            ->where('tenant_id', $tenant->id)
            ->where('direction', 'outbound')
            ->where('created_at', '>=', $todayStart)
            ->whereIn('status', ['delivered', 'read'])
            ->count();

        $failedToday = Message::query()
            ->where('tenant_id', $tenant->id)
            ->where('direction', 'outbound')
            ->where('created_at', '>=', $todayStart)
            ->where('status', 'failed')
            ->count();

        $subscription = $tenant->subscription()->with('plan')->first();
        $remaining = $subscription?->remainingMessages();
        $quotaLabel = $remaining === null
            ? 'Unlimited'
            : number_format($remaining, 0, ',', '.') . ' pesan';
        $planName = $subscription?->plan?->name ?? 'Tanpa Paket';

        return [
            Stat::make('Perangkat Online', "{$connectedDevices} / {$totalDevices}")
                ->description('Nomor WhatsApp aktif terhubung')
                ->color($connectedDevices > 0 ? 'success' : 'warning'),

            Stat::make('Terkirim Hari Ini', number_format($sentToday, 0, ',', '.'))
                ->description("Gagal hari ini: {$failedToday}")
                ->color('primary'),

            Stat::make('Delivered / Read Hari Ini', number_format($deliveredOrReadToday, 0, ',', '.'))
                ->description('Diterima & dibaca oleh penerima')
                ->color('info'),

            Stat::make('Sisa Kuota Bulanan', $quotaLabel)
                ->description("Paket aktif: {$planName}")
                ->color('success'),
        ];
    }
}
