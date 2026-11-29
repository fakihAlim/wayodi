<?php

namespace App\Filament\Admin\Resources\WaNodeResource\Pages;

use App\Filament\Admin\Resources\WaNodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageWaNodes extends ManageRecords
{
    protected static string $resource = WaNodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Server Worker Node'),
        ];
    }
}
