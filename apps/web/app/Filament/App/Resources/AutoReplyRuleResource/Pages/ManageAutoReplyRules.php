<?php

namespace App\Filament\App\Resources\AutoReplyRuleResource\Pages;

use App\Filament\App\Resources\AutoReplyRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAutoReplyRules extends ManageRecords
{
    protected static string $resource = AutoReplyRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Aturan'),
        ];
    }
}
