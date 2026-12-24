<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Device;
use App\Models\Message;
use App\Models\Tenant;
use App\Models\WaNode;
use App\Services\HealthAlertService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminInfrastructureOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        $onlineNodes = WaNode::query()->where('status', 'online')->count();
        $totalNodes = WaNode::query()->count();
        $totalRamMb = (float) WaNode::query()->sum('memory_mb');

        $connectedDevices = Device::query()->where('status', 'connected')->count();
        $totalDevices = Device::query()->count();

        $activeTenants = Tenant::query()->where('is_active', true)->count();

        $messagesToday = Message::query()
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        $disk = app(HealthAlertService::class)->getDiskStats();
        $diskThreshold = (int) config('wagateway.disk_alert_percent', 80);

        return [
            Stat::make('WA Engine Nodes', "{$onlineNodes} / {$totalNodes} Online")
                ->description(sprintf('Total alokasi memori Go: %.1f MB', $totalRamMb))
                ->color($onlineNodes > 0 ? 'success' : 'danger'),

            Stat::make('Total Perangkat Aktif', "{$connectedDevices} / {$totalDevices}")
                ->description('Seluruh sesi nomor lintas pelanggan')
                ->color('primary'),

            Stat::make('Workspace Aktif', (string) $activeTenants)
                ->description(config('wagateway.registration_enabled') ? 'Mode SaaS Publik Aktif' : 'Mode Internal Pribadi')
                ->color('info'),

            Stat::make('Trafik Pesan Hari Ini', number_format($messagesToday, 0, ',', '.'))
                ->description('Inbound + Outbound seluruh sistem')
                ->color('success'),

            Stat::make('Pemakaian Disk Media', $disk['total_gb'] > 0 ? "{$disk['used_percent']}%" : 'N/A')
                ->description($disk['total_gb'] > 0 ? "{$disk['used_gb']} / {$disk['total_gb']} GB (sisa {$disk['free_gb']} GB)" : 'Tidak terbaca')
                ->color($disk['used_percent'] >= $diskThreshold ? 'danger' : ($disk['used_percent'] >= ($diskThreshold - 15) ? 'warning' : 'success')),
        ];
    }
}
