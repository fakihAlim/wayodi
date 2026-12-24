<?php

namespace App\Filament\App\Resources\CampaignResource\Pages;

use App\Filament\App\Resources\CampaignResource;
use App\Models\Campaign;
use App\Models\Tenant;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCampaigns extends ListRecords
{
    protected static string $resource = CampaignResource::class;

    protected string $view = 'filament.app.pages.list-campaigns';

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->updatedActiveTab();
    }

    /**
     * @return array<string, int>
     */
    public function getCampaignCountsProperty(): array
    {
        $counts = [
            'all' => 0,
            'draft' => 0,
            'scheduled' => 0,
            'processing' => 0,
            'paused' => 0,
            'completed' => 0,
            'failed' => 0,
        ];

        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return $counts;
        }

        $rows = Campaign::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->where('tenant_id', $tenant->id)
            ->groupBy('status')
            ->get();

        foreach ($rows as $row) {
            $qty = (int) $row->aggregate;
            $counts['all'] += $qty;
            if ($row->status === 'canceled') {
                $counts['failed'] += $qty;
            } elseif (isset($counts[$row->status])) {
                $counts[$row->status] += $qty;
            }
        }

        return $counts;
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'draft' => Tab::make('Draft')->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'draft')),
            'scheduled' => Tab::make('Terjadwal')->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'scheduled')),
            'processing' => Tab::make('Berjalan')->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'processing')),
            'paused' => Tab::make('Jeda')->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'paused')),
            'completed' => Tab::make('Selesai')->modifyQueryUsing(fn (Builder $q) => $q->where('status', 'completed')),
            'failed' => Tab::make('Gagal / Batal')->modifyQueryUsing(fn (Builder $q) => $q->whereIn('status', ['failed', 'canceled'])),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat Campaign'),
        ];
    }
}
