<?php

namespace App\Filament\App\Resources\MessageResource\Pages;

use App\Filament\App\Pages\SendTestMessage;
use App\Filament\App\Resources\MessageResource;
use App\Models\Message;
use App\Models\Tenant;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMessages extends ListRecords
{
    protected static string $resource = MessageResource::class;

    protected string $view = 'filament.app.pages.list-messages';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendManual')
                ->label('Kirim Manual')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->url(fn (): string => SendTestMessage::getUrl()),
        ];
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->updatedActiveTab();
    }

    /**
     * @return array<string, int>
     */
    public function getStatusCountsProperty(): array
    {
        $counts = [
            'all' => 0,
            'queued' => 0,
            'sent' => 0,
            'delivered' => 0,
            'read' => 0,
            'failed' => 0,
            'inbound' => 0,
            'revoked_edited' => 0,
        ];

        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return $counts;
        }

        $rows = Message::query()
            ->selectRaw('status, direction, COUNT(*) as aggregate')
            ->where('tenant_id', $tenant->id)
            ->groupBy('status', 'direction')
            ->get();

        foreach ($rows as $row) {
            $qty = (int) $row->aggregate;
            $counts['all'] += $qty;

            if ($row->direction === 'inbound') {
                $counts['inbound'] += $qty;
            }
            if (in_array($row->status, ['queued', 'processing'], true)) {
                $counts['queued'] += $qty;
            } elseif (isset($counts[$row->status])) {
                $counts[$row->status] += $qty;
            }
        }

        $counts['revoked_edited'] = Message::query()
            ->where('tenant_id', $tenant->id)
            ->where(function (Builder $q): void {
                $q->where('is_revoked', true)->orWhere('is_edited', true);
            })
            ->count();

        return $counts;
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
            'revoked_edited' => Tab::make('Dihapus / Diedit')
                ->modifyQueryUsing(fn (Builder $query) => $query->where(fn (Builder $q) => $q->where('is_revoked', true)->orWhere('is_edited', true))),
        ];
    }
}
