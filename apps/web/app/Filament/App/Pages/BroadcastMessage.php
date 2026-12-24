<?php

namespace App\Filament\App\Pages;

use App\Filament\App\Resources\MessageResource;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\CampaignRecipient;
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

class BroadcastMessage extends Page
{
    use WithFileUploads;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Broadcast Massal';

    protected static ?string $title = 'Kirim Pesan WhatsApp Massal (Broadcast)';

    protected static string | UnitEnum | null $navigationGroup = 'Operasional WA';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.app.pages.broadcast-message';

    public int $step = 1;

    public string $deviceId = '';

    public string $inputMethod = 'paste'; // 'paste' atau 'csv'

    public string $rawNumbers = '';

    public $csvFile = null;

    public string $messageType = 'text';

    public string $textBody = '';

    public string $mediaUrl = '';

    public $uploadedFile = null;

    public int $delayIntervalSec = 5;

    public int $jitterMaxSec = 3;

    public bool $simulateTyping = true;

    /** @var array<int, array{phone: string, name: string}> */
    public array $parsedRecipients = [];

    public int $duplicateCount = 0;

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

    public function updatedRawNumbers(): void
    {
        $this->parseRecipients();
    }

    public function updatedCsvFile(): void
    {
        $this->parseRecipients();
    }

    public function updatedInputMethod(): void
    {
        $this->parseRecipients();
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->parseRecipients();
            if ($this->deviceId === '') {
                Notification::make()->title('Pilih perangkat pengirim terlebih dahulu')->warning()->send();
                return;
            }
            if (empty($this->parsedRecipients)) {
                Notification::make()->title('Masukkan minimal 1 nomor atau grup tujuan yang valid')->warning()->send();
                return;
            }
            $this->step = 2;
            return;
        }

        if ($this->step === 2) {
            if ($this->messageType === 'text' && trim($this->textBody) === '') {
                Notification::make()->title('Isi pesan broadcast wajib diisi')->warning()->send();
                return;
            }
            if ($this->messageType !== 'text' && ! $this->uploadedFile && trim($this->mediaUrl) === '') {
                Notification::make()->title('Unggah file atau isi URL media terlebih dahulu')->warning()->send();
                return;
            }
            $this->step = 3;
        }
    }

    public function prevStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function goToStep(int $target): void
    {
        if ($target < 1 || $target > 3) {
            return;
        }
        if ($target < $this->step) {
            $this->step = $target;
            return;
        }
        if ($target === 2 && $this->step === 1) {
            $this->nextStep();
        } elseif ($target === 3) {
            if ($this->step === 1) {
                $this->nextStep();
            }
            if ($this->step === 2) {
                $this->nextStep();
            }
        }
    }

    public function insertTag(string $tag): void
    {
        $spacer = ($this->textBody !== '' && ! str_ends_with($this->textBody, ' ')) ? ' ' : '';
        $this->textBody .= $spacer . $tag;
    }

    public function addGroupRecipient(string $groupJid): void
    {
        $groupJid = trim($groupJid);
        if ($groupJid === '' || ! str_ends_with($groupJid, '@g.us')) {
            return;
        }

        $groupName = $groupJid;
        foreach ($this->groups as $g) {
            if (($g['jid'] ?? '') === $groupJid) {
                $groupName = (string) ($g['name'] ?? $groupJid);
                break;
            }
        }

        $entry = "{$groupName}|{$groupJid}";
        $current = trim($this->rawNumbers);
        if (! str_contains($current, $groupJid)) {
            $this->rawNumbers = $current === '' ? $entry : "{$current}; {$entry}";
            $this->inputMethod = 'paste';
            $this->parseRecipients();
        }
    }

    public function parseRecipients(): void
    {
        $recipients = [];
        $duplicates = 0;
        $seen = [];

        if ($this->inputMethod === 'paste') {
            // Pisahkan berdasarkan titik koma (;), koma (,), atau baris baru (enter)
            $tokens = preg_split('/[;,\r\n]+/', (string) $this->rawNumbers);
            if (is_array($tokens)) {
                foreach ($tokens as $token) {
                    $token = trim((string) $token);
                    if ($token === '') {
                        continue;
                    }

                    // Mendukung format "Nama|Nomor" atau "Nomor"
                    $parts = explode('|', $token);
                    if (count($parts) >= 2) {
                        $name = trim($parts[0]);
                        $phone = trim($parts[1]);
                    } else {
                        $name = 'Pelanggan';
                        $phone = $token;
                    }

                    // Dukung JID grup (@g.us) secara langsung maupun nomor telepon biasa
                    if (str_ends_with($phone, '@g.us')) {
                        if (isset($seen[$phone])) {
                            $duplicates++;
                            continue;
                        }
                        $seen[$phone] = true;
                        $recipients[] = [
                            'phone' => $phone,
                            'name' => $name,
                        ];
                        continue;
                    }

                    // Bersihkan karakter selain digit
                    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
                    if (strlen($cleanPhone) < 7) {
                        continue;
                    }

                    // Normalisasi 08... ke 628...
                    if (str_starts_with($cleanPhone, '0')) {
                        $cleanPhone = '62' . substr($cleanPhone, 1);
                    }

                    if (isset($seen[$cleanPhone])) {
                        $duplicates++;
                        continue;
                    }

                    $seen[$cleanPhone] = true;
                    $recipients[] = [
                        'phone' => $cleanPhone,
                        'name' => $name,
                    ];
                }
            }
        } elseif ($this->inputMethod === 'csv' && $this->csvFile) {
            $path = $this->csvFile->getRealPath();
            if ($path && file_exists($path)) {
                $handle = fopen($path, 'r');
                if ($handle !== false) {
                    $isHeader = true;
                    $phoneCol = 0;
                    $nameCol = 1;

                    while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                        // Jika delimiternya titik koma di CSV
                        if (count($row) === 1 && str_contains($row[0], ';')) {
                            $row = str_getcsv($row[0], ';');
                        }

                        if (empty($row) || empty(trim($row[0] ?? ''))) {
                            continue;
                        }

                        if ($isHeader) {
                            $isHeader = false;
                            // Cek apakah baris 1 header (cth: phone, nomor, hp, telepon)
                            $firstVal = strtolower(trim($row[0]));
                            if (in_array($firstVal, ['phone', 'nomor', 'no_hp', 'telepon', 'whatsapp', 'wa', 'number', 'kontak'], true)) {
                                $phoneCol = 0;
                                $nameCol = 1;
                                continue;
                            }
                        }

                        $phone = trim($row[$phoneCol] ?? '');
                        $name = trim($row[$nameCol] ?? 'Pelanggan');

                        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
                        if (strlen($cleanPhone) < 7) {
                            continue;
                        }

                        if (str_starts_with($cleanPhone, '0')) {
                            $cleanPhone = '62' . substr($cleanPhone, 1);
                        }

                        if (isset($seen[$cleanPhone])) {
                            $duplicates++;
                            continue;
                        }

                        $seen[$cleanPhone] = true;
                        $recipients[] = [
                            'phone' => $cleanPhone,
                            'name' => $name,
                        ];
                    }
                    fclose($handle);
                }
            }
        }

        $this->parsedRecipients = $recipients;
        $this->duplicateCount = $duplicates;
    }

    public function sendBroadcast(MessageDispatcher $dispatcher): void
    {
        $this->parseRecipients();

        $this->validate([
            'deviceId' => ['required', 'string'],
            'messageType' => ['required', 'in:text,image,document,video,audio'],
            'textBody' => ['nullable', 'string', 'max:10000'],
            'mediaUrl' => ['nullable', 'url', 'max:500'],
            'uploadedFile' => ['nullable', 'file', 'max:16384'],
            'delayIntervalSec' => ['required', 'integer', 'min:1', 'max:300'],
        ]);

        if (empty($this->parsedRecipients)) {
            Notification::make()
                ->title('Tidak ada nomor tujuan valid yang terdeteksi')
                ->body('Pastikan Anda telah memasukkan daftar nomor telepon dengan format yang benar.')
                ->warning()
                ->send();
            return;
        }

        /** @var Tenant|null $tenant */
        $tenant = Filament::getTenant();
        $device = Device::query()
            ->where('tenant_id', $tenant?->id)
            ->find($this->deviceId);

        if (! $device || $device->status !== 'connected') {
            Notification::make()
                ->title('Perangkat WhatsApp belum terhubung')
                ->body('Pastikan perangkat yang dipilih berstatus CONNECTED.')
                ->danger()
                ->send();
            return;
        }

        if ($this->messageType === 'text' && trim($this->textBody) === '') {
            Notification::make()->title('Isi template pesan teks wajib diisi')->warning()->send();
            return;
        }

        if ($this->messageType !== 'text' && ! $this->uploadedFile && trim($this->mediaUrl) === '') {
            Notification::make()->title('Unggah berkas atau isi URL media terlebih dahulu')->warning()->send();
            return;
        }

        $phoneList = array_column($this->parsedRecipients, 'phone');
        $optedOutPhones = Contact::query()
            ->where('tenant_id', $device->tenant_id)
            ->where('is_opted_out', true)
            ->whereIn('phone_number', $phoneList)
            ->pluck('phone_number')
            ->flip();

        $activeRecipients = [];
        $skippedOptOut = 0;
        foreach ($this->parsedRecipients as $recipient) {
            if ($optedOutPhones->has($recipient['phone'])) {
                $skippedOptOut++;
                continue;
            }
            $activeRecipients[] = $recipient;
        }

        if ($activeRecipients === []) {
            Notification::make()
                ->title('Semua penerima berada dalam daftar opt-out')
                ->warning()
                ->send();
            return;
        }

        $total = count($activeRecipients);
        $staggeredBase = max(1, $this->delayIntervalSec);
        $jitterMax = max(0, min(60, (int) $this->jitterMaxSec));

        try {
            $campaign = Campaign::query()->create([
                'tenant_id' => $device->tenant_id,
                'device_id' => $device->id,
                'created_by' => auth()->id(),
                'name' => 'Broadcast ' . now()->timezone((string) config('wagateway.display_timezone', 'Asia/Jakarta'))->format('d M Y H:i'),
                'type' => $this->messageType,
                'message_template' => $this->textBody ?: null,
                'media_url' => $this->mediaUrl ?: null,
                'delay_seconds' => $staggeredBase,
                'jitter_max_sec' => $jitterMax,
                'simulate_typing' => $this->simulateTyping,
                'status' => 'processing',
                'started_at' => now(),
                'total_recipients' => $total,
            ]);

            $cumulativeDelay = 0;
            $batchItems = [];
            $recipientRows = [];
            $now = now();

            foreach ($activeRecipients as $idx => $recipient) {
                $personalizedText = str_replace(
                    ['{name}', '{phone}', '{nama}', '{nomor}'],
                    [$recipient['name'], $recipient['phone'], $recipient['name'], $recipient['phone']],
                    $this->textBody
                );

                $batchItems[] = [
                    'to' => $recipient['phone'],
                    'type' => $this->messageType,
                    'text' => $personalizedText ?: null,
                    'media_url' => $this->mediaUrl ?: null,
                    'source' => 'broadcast',
                    'campaign_id' => $campaign->id,
                    'options' => [
                        'typing' => $this->simulateTyping,
                        'delay_seconds' => $cumulativeDelay,
                    ],
                    'metadata' => [
                        'broadcast' => true,
                        'campaign_id' => $campaign->id,
                        'recipient_name' => $recipient['name'],
                        'batch_index' => $idx + 1,
                        'batch_total' => $total,
                    ],
                ];

                $recipientRows[] = [
                    'campaign_id' => $campaign->id,
                    'phone_number' => $recipient['phone'],
                    'recipient_name' => $recipient['name'],
                    'status' => 'queued',
                    'processed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $jitter = $jitterMax > 0 ? random_int(0, $jitterMax) : 0;
                $cumulativeDelay += $staggeredBase + $jitter;
            }

            $queuedCount = $dispatcher->queueOutboundBatch($device, $batchItems, $this->uploadedFile);

            foreach (array_chunk($recipientRows, 200) as $chunk) {
                CampaignRecipient::query()->insert($chunk);
            }

            AuditLog::record('broadcast.queued', $campaign, [
                'queued' => $queuedCount,
                'skipped_opt_out' => $skippedOptOut,
                'device_id' => $device->id,
            ], $device->tenant_id);

            $estMinutes = ceil($cumulativeDelay / 60);
            $extra = $skippedOptOut > 0 ? " ({$skippedOptOut} dilewati karena opt-out)" : '';

            Notification::make()
                ->title('Broadcast Berhasil Dijadwalkan!')
                ->body("{$queuedCount} pesan masuk antrean wa-broadcast{$extra}. Tercatat di Campaign Terjadwal. Estimasi selesai ~{$estMinutes} menit.")
                ->success()
                ->send();

            $this->redirect(MessageResource::getUrl('index'));
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal menjadwalkan broadcast')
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

    public function getGroupsProperty(): array
    {
        if ($this->deviceId === '') {
            return [];
        }

        $cached = Cache::get("wa_groups_{$this->deviceId}");

        return is_array($cached) ? $cached : [];
    }
}
