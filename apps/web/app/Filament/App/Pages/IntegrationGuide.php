<?php

namespace App\Filament\App\Pages;

use App\Models\Device;
use App\Models\Tenant;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use UnitEnum;

class IntegrationGuide extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-puzzle-piece';

    protected static ?string $navigationLabel = 'Panduan Integrasi';

    protected static ?string $title = 'Panduan Integrasi ke Sistem Eksternal';

    protected static string | UnitEnum | null $navigationGroup = 'Integrasi & API';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.app.pages.integration-guide';

    public string $activeTab = 'laravel';

    public string $selectedDeviceId = '';

    public function mount(): void
    {
        $firstDevice = $this->getDevicesProperty()->first();
        if ($firstDevice) {
            $this->selectedDeviceId = $firstDevice->id;
        }
    }

    public function getDevicesProperty(): Collection
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return collect();
        }

        return Device::query()
            ->where('tenant_id', $tenant->id)
            ->orderBy('name')
            ->get();
    }

    public function getBaseUrlProperty(): string
    {
        return rtrim((string) config('app.url', 'https://wa.yodi.my.id'), '/');
    }

    public function getSampleTokenProperty(): string
    {
        if ($this->selectedDeviceId !== '') {
            $device = $this->getDevicesProperty()->firstWhere('id', $this->selectedDeviceId);
            if ($device) {
                return $device->revealApiToken();
            }
        }

        return 'wag_dev_TOKEN_PERANGKAT_ANDA';
    }
}
