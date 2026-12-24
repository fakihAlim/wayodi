<?php

namespace App\Filament\App\Resources\ContactResource\Pages;

use App\Filament\App\Resources\ContactResource;
use App\Models\Contact;
use App\Services\MediaAutoDownloadService;
use App\Services\PhonebookSyncService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditContact extends EditRecord
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        if ($this->record instanceof Contact) {
            app(PhonebookSyncService::class)->pushContactToEngine($this->record);
            app(MediaAutoDownloadService::class)->syncContactConversationsAndDevices($this->record);
        }
    }
}
