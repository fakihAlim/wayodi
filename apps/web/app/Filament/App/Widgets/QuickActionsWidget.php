<?php

namespace App\Filament\App\Widgets;

use App\Filament\App\Pages\BroadcastMessage;
use App\Filament\App\Pages\IntegrationGuide;
use App\Filament\App\Pages\SendTestMessage;
use App\Filament\App\Pages\SharedInbox;
use App\Filament\App\Resources\ContactResource;
use App\Filament\App\Resources\DeviceResource;
use App\Filament\App\Resources\MessageResource;
use App\Models\Device;
use App\Models\Message;
use App\Models\Tenant;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class QuickActionsWidget extends Widget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.app.widgets.quick-actions-widget';

    protected function getViewData(): array
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();

        $connectedDevices = 0;
        $totalDevices = 0;
        $failedToday = 0;

        if ($tenant) {
            $totalDevices = Device::query()->where('tenant_id', $tenant->id)->count();
            $connectedDevices = Device::query()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'connected')
                ->count();
            $failedToday = Message::query()
                ->where('tenant_id', $tenant->id)
                ->where('direction', 'outbound')
                ->where('status', 'failed')
                ->where('created_at', '>=', now()->startOfDay())
                ->count();
        }

        return [
            'connectedDevices' => $connectedDevices,
            'totalDevices' => $totalDevices,
            'failedToday' => $failedToday,
            'links' => [
                'inbox' => SharedInbox::getUrl(),
                'send' => SendTestMessage::getUrl(),
                'broadcast' => BroadcastMessage::getUrl(),
                'devices' => DeviceResource::getUrl(),
                'contacts' => ContactResource::getUrl(),
                'messages' => MessageResource::getUrl(),
                'guide' => IntegrationGuide::getUrl(),
            ],
        ];
    }
}
