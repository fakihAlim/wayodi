<?php

namespace App\Filament\App\Resources\ContactResource\Pages;

use App\Exceptions\QuotaExceededException;
use App\Filament\App\Resources\ContactResource;
use App\Models\Contact;
use App\Models\Tenant;
use App\Services\MediaAutoDownloadService;
use App\Services\PhonebookSyncService;
use App\Services\QuotaGuardService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;

class CreateContact extends CreateRecord
{
    protected static string $resource = ContactResource::class;

    protected function beforeCreate(): void
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return;
        }

        try {
            app(QuotaGuardService::class)->ensureCanCreateContact($tenant, 1);
        } catch (QuotaExceededException $e) {
            Notification::make()
                ->title('Batas Penyimpanan Kontak Tercapai')
                ->body($e->getMessage())
                ->danger()
                ->send();

            throw new Halt();
        }
    }

    protected function afterCreate(): void
    {
        if ($this->record instanceof Contact) {
            app(PhonebookSyncService::class)->pushContactToEngine($this->record);
            app(MediaAutoDownloadService::class)->syncContactConversationsAndDevices($this->record);
        }
    }
}
