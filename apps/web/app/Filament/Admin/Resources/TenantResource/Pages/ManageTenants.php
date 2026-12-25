<?php

namespace App\Filament\Admin\Resources\TenantResource\Pages;

use App\Filament\Admin\Resources\TenantResource;
use App\Models\Tenant;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageTenants extends ManageRecords
{
    protected static string $resource = TenantResource::class;

    public function getTabs(): array
    {
        $pendingCount = Tenant::query()
            ->where(function (Builder $q): void {
                $q->where('is_active', false)
                    ->orWhereHas('subscription', fn (Builder $sub) => $sub->where('status', 'pending_approval'));
            })
            ->count();

        return [
            'all' => Tab::make('Semua'),
            'pending' => Tab::make('Menunggu Verifikasi')
                ->badge($pendingCount > 0 ? (string) $pendingCount : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $q) => $q->where(function (Builder $inner): void {
                    $inner->where('is_active', false)
                        ->orWhereHas('subscription', fn (Builder $sub) => $sub->where('status', 'pending_approval'));
                })),
            'active' => Tab::make('Aktif')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('is_active', true)),
            'inactive' => Tab::make('Nonaktif')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('is_active', false)),
        ];
    }
}
