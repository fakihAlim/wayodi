<?php

namespace App\Filament\App\Resources\MessageResource\Pages;

use App\Filament\App\Pages\SendTestMessage;
use App\Filament\App\Resources\MessageResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMessages extends ListRecords
{
    protected static string $resource = MessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendManual')
                ->label('Kirim Pesan Manual / Tes')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->url(fn (): string => SendTestMessage::getUrl()),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'queued' => Tab::make('Antrean')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['queued', 'processing'])),
            'sent' => Tab::make('Sent')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'sent')),
            'delivered' => Tab::make('Delivered')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'delivered')),
            'read' => Tab::make('Read')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'read')),
            'failed' => Tab::make('Gagal')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'failed')),
            'inbound' => Tab::make('Pesan Masuk')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('direction', 'inbound')),
        ];
    }
}
