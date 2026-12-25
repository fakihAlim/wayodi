<?php

namespace App\Filament\App\Resources\WebhookDeliveryResource\Pages;

use App\Filament\App\Resources\WebhookDeliveryResource;
use App\Models\Tenant;
use App\Models\WebhookDelivery;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListWebhookDeliveries extends ListRecords
{
    protected static string $resource = WebhookDeliveryResource::class;

    protected string $view = 'filament.app.pages.list-webhook-deliveries';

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
            'success' => 0,
            'pending' => 0,
            'failed' => 0,
        ];

        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return $counts;
        }

        $rows = WebhookDelivery::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->where('tenant_id', $tenant->id)
            ->groupBy('status')
            ->get();

        foreach ($rows as $row) {
            $qty = (int) $row->aggregate;
            $counts['all'] += $qty;
            if (isset($counts[$row->status])) {
                $counts[$row->status] += $qty;
            } else {
                $counts['failed'] += $qty;
            }
        }

        return $counts;
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'success' => Tab::make('Sukses')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'success')),
            'pending' => Tab::make('Pending')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pending')),
            'failed' => Tab::make('Gagal')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotIn('status', ['success', 'pending'])),
        ];
    }
}
