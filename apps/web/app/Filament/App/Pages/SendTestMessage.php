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

    public bool $linkPreview = false;

    public bool $viewOnce = false;

    public bool $asForward = false;

    public string $latitude = '';

    public string $longitude = '';

    public string $locationName = '';

    public string $locationAddress = '';

    public string $contactName = '';

    public string $contactPhone = '';

    public string $pollQuestion = '';

    public string $pollOptionsRaw = '';

    public int $pollSelectableCount = 1;

    public bool $groupsLoaded = false;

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

    public function updatedDeviceId(): void
    {
        $this->groupsLoaded = false;
        $this->loadGroups();
    }

    public function loadGroups(bool $force = false): void
    {
        $this->groupsLoaded = true;
        if ($this->deviceId === '') {
            return;
        }

        $cacheKey = "wa_groups_{$this->deviceId}";
        if (! $force && Cache::has($cacheKey)) {
            return;
        }

        $tenant = Filament::getTenant();
        $device = Device::query()
            ->with('waNode')
            ->where('tenant_id', $tenant?->id)
            ->find($this->deviceId);

        if (! $device || $device->status !== 'connected') {
            return;
        }

        try {
            $groups = app(WaEngineClient::class)->listGroups($device, 6);
            Cache::put($cacheKey, $groups, 300);
        } catch (Throwable) {
            Cache::put($cacheKey, [], 60);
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
            'recipient' => ['required', 'string', 'max:80'],
            'messageType' => ['required', 'in:text,image,document,video,audio,sticker,location,contact,poll'],
            'textBody' => ['nullable', 'string', 'max:10000'],
            'mediaUrl' => ['nullable', 'url', 'max:500'],
            'uploadedFile' => ['nullable', 'file', 'max:16384'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'pollSelectableCount' => ['nullable', 'integer', 'min:1', 'max:12'],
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

        if (in_array($this->messageType, ['image', 'document', 'video', 'audio', 'sticker'], true) && ! $this->uploadedFile && trim($this->mediaUrl) === '') {
            Notification::make()->title('Unggah file atau isi URL media terlebih dahulu')->warning()->send();
            return;
        }

        $metadata = [];
        $textToSend = $this->textBody ?: null;

        if ($this->messageType === 'location') {
            if ($this->latitude === '' || $this->longitude === '') {
                Notification::make()->title('Latitude dan Longitude wajib diisi')->warning()->send();
                return;
            }
            $metadata['latitude'] = (float) $this->latitude;
            $metadata['longitude'] = (float) $this->longitude;
            $metadata['location_name'] = trim($this->locationName) ?: null;
            $metadata['location_address'] = trim($this->locationAddress) ?: null;
            $textToSend = trim($this->locationName) ?: "{$this->latitude}, {$this->longitude}";
        } elseif ($this->messageType === 'contact') {
            if (trim($this->contactName) === '' || trim($this->contactPhone) === '') {
                Notification::make()->title('Nama dan nomor kontak wajib diisi')->warning()->send();
                return;
            }
            $metadata['contact_name'] = trim($this->contactName);
            $metadata['contact_phone'] = trim($this->contactPhone);
            $textToSend = trim($this->contactName);
        } elseif ($this->messageType === 'poll') {
            $options = array_values(array_filter(array_map('trim', preg_split('/[\r\n;]+/', $this->pollOptionsRaw) ?: [])));
            if (trim($this->pollQuestion) === '' || count($options) < 2) {
                Notification::make()->title('Pertanyaan dan minimal 2 opsi poll wajib diisi')->warning()->send();
                return;
            }
            $metadata['poll_question'] = trim($this->pollQuestion);
            $metadata['poll_options'] = $options;
            $metadata['poll_selectable_count'] = max(1, min(count($options), $this->pollSelectableCount));
            $textToSend = trim($this->pollQuestion);
        }

        if ($this->asForward) {
            $metadata['forward'] = true;
        }
        if ($this->messageType === 'text' && $this->linkPreview) {
            $metadata['link_preview'] = true;
        }
        if (in_array($this->messageType, ['image', 'video'], true) && $this->viewOnce) {
            $metadata['view_once'] = true;
        }

        try {
            $msg = $dispatcher->queueOutbound($device, [
                'to' => $this->recipient,
                'type' => $this->messageType,
                'text' => $textToSend,
                'media_url' => $this->mediaUrl ?: null,
                'file' => $this->uploadedFile,
                'source' => 'dashboard',
                'metadata' => array_filter($metadata, fn ($v) => $v !== null) ?: null,
                'options' => [
                    'typing' => $this->simulateTyping,
                ],
            ]);

            $this->reset(['textBody', 'mediaUrl', 'uploadedFile', 'latitude', 'longitude', 'locationName', 'locationAddress', 'contactName', 'contactPhone', 'pollQuestion', 'pollOptionsRaw', 'viewOnce', 'asForward', 'linkPreview']);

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
            ->select(['id', 'name', 'phone_number'])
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

        $cached = Cache::get("wa_groups_{$this->deviceId}");

        return is_array($cached) ? $cached : [];
    }
}
