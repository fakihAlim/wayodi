<?php

namespace App\Filament\App\Resources\DeviceResource\Pages;

use App\Filament\App\Resources\DeviceResource;
use App\Models\Device;
use App\Models\Tenant;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDevices extends ListRecords
{
    protected static string $resource = DeviceResource::class;

    protected string $view = 'filament.app.pages.list-devices';

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->updatedActiveTab();
    }

    /**
     * @return array<string, int>
     */
    public function getDeviceCountsProperty(): array
    {
        $counts = ['all' => 0, 'connected' => 0, 'waiting' => 0, 'offline' => 0];
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return $counts;
        }

        $rows = Device::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->where('tenant_id', $tenant->id)
            ->groupBy('status')
            ->get();

        foreach ($rows as $row) {
            $qty = (int) $row->aggregate;
            $counts['all'] += $qty;
            if ($row->status === 'connected') {
                $counts['connected'] += $qty;
            } elseif (in_array($row->status, ['connecting', 'qr_waiting', 'pairing_waiting'], true)) {
                $counts['waiting'] += $qty;
            } else {
                $counts['offline'] += $qty;
            }
        }

        return $counts;
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'connected' => Tab::make('Terhubung')->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'connected')),
            'waiting' => Tab::make('Menunggu')->modifyQueryUsing(fn (Builder $q) => $q->whereIn('status', ['connecting', 'qr_waiting', 'pairing_waiting'])),
            'offline' => Tab::make('Terputus')->modifyQueryUsing(fn (Builder $q) => $q->whereIn('status', ['disconnected', 'logged_out'])),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Perangkat WA'),
        ];
    }
}
