<?php

namespace App\Filament\App\Pages;

use App\Models\Device;
use App\Models\SystemSetting;
use App\Models\Tenant;
use App\Services\ChatwootService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;
use UnitEnum;

class ChatwootIntegration extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Chatwoot';

    protected static ?string $title = 'Integrasi Chatwoot (Two-Way Sync)';

    protected static string | UnitEnum | null $navigationGroup = 'Developer';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.app.pages.chatwoot-integration';

    public string $deviceId = '';

    public bool $enabled = false;

    public string $baseUrl = '';

    public string $accountId = '';

    public string $inboxId = '';

    public string $apiToken = '';

    public string $webhookSecret = '';

    public bool $includeOutgoing = true;

    public function mount(ChatwootService $chatwoot): void
    {
        $tenant = $this->getTenant();
        if ($tenant) {
            $firstId = (string) (Device::query()->where('tenant_id', $tenant->id)->value('id') ?? '');
            if ($firstId !== '') {
                $this->deviceId = $firstId;
                $this->loadDeviceConfig($chatwoot);
            }
        }
    }

    public function selectDevice(string $id, ChatwootService $chatwoot): void
    {
        $this->deviceId = $id;
        $this->loadDeviceConfig($chatwoot);
    }

    public function updatedDeviceId(ChatwootService $chatwoot): void
    {
        $this->loadDeviceConfig($chatwoot);
    }

    protected function loadDeviceConfig(ChatwootService $chatwoot): void
    {
        $device = $this->resolveDevice();
        if (! $device) {
            return;
        }

        $cfg = $chatwoot->getConfig($device);
        $this->enabled = $cfg['enabled'];
        $this->baseUrl = $cfg['base_url'];
        $this->accountId = $cfg['account_id'];
        $this->inboxId = $cfg['inbox_id'];
        $this->apiToken = $cfg['api_token'];
        $this->webhookSecret = $cfg['webhook_secret'];
        $this->includeOutgoing = $cfg['include_outgoing'];
    }

    public function save(ChatwootService $chatwoot): void
    {
        $device = $this->resolveDevice();
        if (! $device) {
            Notification::make()->title('Pilih perangkat WhatsApp terlebih dahulu')->warning()->send();
            return;
        }

        $saved = $chatwoot->saveConfig($device, [
            'enabled' => $this->enabled,
            'base_url' => $this->baseUrl,
            'account_id' => $this->accountId,
            'inbox_id' => $this->inboxId,
            'api_token' => $this->apiToken,
            'webhook_secret' => $this->webhookSecret,
            'include_outgoing' => $this->includeOutgoing,
        ]);

        $this->webhookSecret = $saved['webhook_secret'];

        Notification::make()
            ->title('Pengaturan Chatwoot disimpan')
            ->success()
            ->send();
    }

    public function testConnection(ChatwootService $chatwoot): void
    {
        try {
            $inboxes = $chatwoot->testConnection([
                'base_url' => $this->baseUrl,
                'account_id' => $this->accountId,
                'api_token' => $this->apiToken,
            ]);

            Notification::make()
                ->title('Koneksi Chatwoot berhasil!')
                ->body('Ditemukan ' . count($inboxes) . ' inbox pada akun Chatwoot Anda.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Koneksi Chatwoot gagal')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getDevicesProperty()
    {
        $tenant = $this->getTenant();
        if (! $tenant) {
            return collect();
        }

        return Device::query()->where('tenant_id', $tenant->id)->orderBy('name')->get();
    }

    /**
     * @return array<string, bool>
     */
    public function getDeviceEnabledMapProperty(): array
    {
        $devices = $this->getDevicesProperty();
        if ($devices->isEmpty()) {
            return [];
        }

        $keys = $devices->map(fn (Device $d): string => "chatwoot:{$d->id}")->all();
        $rows = SystemSetting::query()->whereIn('key', $keys)->pluck('value', 'key');

        $map = [];
        foreach ($devices as $dev) {
            $raw = $rows->get("chatwoot:{$dev->id}");
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            $map[$dev->id] = (bool) ($decoded['enabled'] ?? false);
        }

        return $map;
    }

    public function getWebhookUrlProperty(): string
    {
        if ($this->deviceId === '') {
            return '';
        }

        $base = rtrim((string) config('app.url'), '/');
        $url = "{$base}/api/webhooks/chatwoot/{$this->deviceId}";

        return $this->webhookSecret !== '' ? "{$url}?secret={$this->webhookSecret}" : $url;
    }

    protected function resolveDevice(): ?Device
    {
        $tenant = $this->getTenant();
        if (! $tenant || $this->deviceId === '') {
            return null;
        }

        return Device::query()->where('tenant_id', $tenant->id)->find($this->deviceId);
    }

    protected function getTenant(): ?Tenant
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();

        return $tenant;
    }
}
