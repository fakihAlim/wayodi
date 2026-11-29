<?php

namespace App\Filament\App\Resources\ContactGroupResource\Pages;

use App\Filament\App\Resources\ContactGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageContactGroups extends ManageRecords
{
    protected static string $resource = ContactGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat Grup Kontak'),
        ];
    }
}
