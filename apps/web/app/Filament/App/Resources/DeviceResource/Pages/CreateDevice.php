<?php

namespace App\Filament\App\Resources\DeviceResource\Pages;

use App\Exceptions\QuotaExceededException;
use App\Filament\App\Resources\DeviceResource;
use App\Models\Tenant;
use App\Services\QuotaGuardService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;

class CreateDevice extends CreateRecord
{
    protected static string $resource = DeviceResource::class;

    protected function beforeCreate(): void
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return;
        }

        try {
            app(QuotaGuardService::class)->ensureCanCreateDevice($tenant);
        } catch (QuotaExceededException $e) {
            Notification::make()
                ->title('Batas Paket Tercapai')
                ->body($e->getMessage())
                ->danger()
                ->send();

            throw new Halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('connect', ['record' => $this->getRecord()]);
    }
}
