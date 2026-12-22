<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Resources\MessageResource;
use App\Models\Contact;
use App\Models\Device;
use App\Models\Tenant;
use App\Services\MessageDispatcher;
use App\Services\WaEngineClient;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;
use Livewire\WithFileUploads;
use Throwable;
use UnitEnum;

class SendTestMessage extends Page
{
    use WithFileUploads;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $navigationLabel = 'Kirim Pesan Manual';

    protected static ?string $title = 'Kirim Pesan Manual / Uji Coba';

    protected static string | UnitEnum | null $navigationGroup = 'Operasional WA';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.app.pages.send-test-message';

    public string $deviceId = '';

    public string $recipient = '';

    public string $messageType = 'text';

    public string $textBody = '';

    public string $mediaUrl = '';

    public $uploadedFile = null;

    public bool $simulateTyping = true;

    public function mount(): void
    {
        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        if ($tenant) {
            $firstConnected = Device::query()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'connected')
                ->value('id');
            $this->deviceId = (string) ($firstConnected ?? Device::query()->where('tenant_id', $tenant->id)->value('id') ?? '');
        }
    }

    public function selectContactPhone(string $phone): void
    {
        if ($phone !== '') {
            $this->recipient = $phone;
        }
    }

    public function send(MessageDispatcher $dispatcher): void
    {
        $this->validate([
            'deviceId' => ['required', 'string'],
            'recipient' => ['required', 'string', 'max:35'],
            'messageType' => ['required', 'in:text,image,document,video,audio'],
            'textBody' => ['nullable', 'string', 'max:10000'],
            'mediaUrl' => ['nullable', 'url', 'max:500'],
            'uploadedFile' => ['nullable', 'file', 'max:16384'],
        ]);

        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        $device = Device::query()
            ->where('tenant_id', $tenant?->id)
            ->find($this->deviceId);

        if (! $device) {
            Notification::make()->title('Pilih perangkat WhatsApp yang valid')->danger()->send();
            return;
        }

        if ($this->messageType === 'text' && trim($this->textBody) === '') {
            Notification::make()->title('Isi pesan teks wajib diisi')->warning()->send();
            return;
        }

        if ($this->messageType !== 'text' && ! $this->uploadedFile && trim($this->mediaUrl) === '') {
            Notification::make()->title('Unggah file atau isi URL media terlebih dahulu')->warning()->send();
            return;
        }

        try {
            $msg = $dispatcher->queueOutbound($device, [
                'to' => $this->recipient,
                'type' => $this->messageType,
                'text' => $this->textBody ?: null,
                'media_url' => $this->mediaUrl ?: null,
                'file' => $this->uploadedFile,
                'source' => 'dashboard',
                'options' => [
                    'typing' => $this->simulateTyping,
                ],
            ]);

            $this->reset(['textBody', 'mediaUrl', 'uploadedFile']);

            Notification::make()
                ->title('Pesan berhasil masuk antrean kirim')
                ->body("ID Pesan: {$msg->id} → {$msg->phone_number}")
                ->success()
                ->send();

            $this->redirect(MessageResource::getUrl('index'));
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal mengirim pesan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getDevicesProperty()
    {
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return collect();
        }

        return Device::query()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('status')
            ->get();
    }

    public function getContactsProperty()
    {
        $tenant = Filament::getTenant();
        if (! $tenant) {
            return collect();
        }

        return Contact::query()
            ->where('tenant_id', $tenant->id)
            ->orderBy('name')
            ->limit(200)
            ->get();
    }

    public function getGroupsProperty(): array
    {
        if ($this->deviceId === '') {
            return [];
        }

        $tenant = Filament::getTenant();
        $device = Device::query()
            ->with('waNode')
            ->where('tenant_id', $tenant?->id)
            ->find($this->deviceId);

        if (! $device || $device->status !== 'connected') {
            return [];
        }

        return Cache::remember("wa_groups_{$device->id}", 60, function () use ($device): array {
            try {
                return app(WaEngineClient::class)->listGroups($device);
            } catch (Throwable) {
                return [];
            }
        });
    }
}
